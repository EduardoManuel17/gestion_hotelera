<?php
/**
 * ticket.php
 * Módulo de generación de comprobantes de pago en formato PDF.
 * Utiliza la librería FPDF para renderizar el recibo detallado (Hospedaje + Consumos).
 */

// Inclusión de librería FPDF y configuración de base de datos
require('recursos/lib/fpdf/fpdf.php');
require_once 'config/conexion.php';

// 1. Validación de parámetros de entrada
if (!isset($_GET['id'])) {
    die("Error crítico: No se especificó el identificador de la reserva.");
}
$id_reserva = $_GET['id'];

// 2. Recuperación de datos maestros de la reserva
// Se realiza un JOIN múltiple para consolidar información de:
// Reserva, Cliente, Habitación y Categoría en una sola consulta eficiente.
$sql = "SELECT r.*, c.nombre as cli_nombre, c.apellido as cli_apellido, c.documento, 
               h.numero as num_habitacion, cat.nombre as categoria
        FROM reservas r
        INNER JOIN clientes c ON r.id_cliente = c.id_cliente
        INNER JOIN habitaciones h ON r.id_habitacion = h.id_habitacion
        INNER JOIN categorias cat ON h.id_categoria = cat.id_categoria
        WHERE r.id_reserva = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id_reserva]);
$reserva = $stmt->fetch(PDO::FETCH_ASSOC);

// Verificación de existencia
if (!$reserva) {
    die("Error: La reserva solicitada no existe en el sistema.");
}

// 3. Recuperación del desglose de consumos adicionales
// Obtiene la lista de servicios/productos cargados a la cuenta de la habitación.
$sqlConsumos = "SELECT s.nombre, c.cantidad, c.total_consumo 
                FROM consumos c 
                INNER JOIN servicios s ON c.id_servicio = s.id_servicio 
                WHERE c.id_reserva = :id";
$stmtC = $pdo->prepare($sqlConsumos);
$stmtC->execute([':id' => $id_reserva]);
$consumos = $stmtC->fetchAll(PDO::FETCH_ASSOC);

// Cálculo de Totales Financieros
$total_extras = 0;
foreach ($consumos as $c) {
    $total_extras += $c['total_consumo'];
}

// Cálculo del Gran Total (Hospedaje + Extras)
$gran_total = $reserva['total_habitacion'] + $total_extras;

// 4. Definición de la clase PDF (Extiende FPDF)
class PDF extends FPDF {
    
    // Encabezado de página
    function Header() {
        // Logotipo (Comentado: Requiere archivo físico)
        // $this->Image('recursos/img/logo.png',10,6,30);
        
        $this->SetFont('Arial', 'B', 15);
        // Movernos a la derecha
        $this->Cell(80);
        // Título
        $this->Cell(30, 10, 'RECIBO DE PAGO', 0, 0, 'C');
        // Salto de línea
        $this->Ln(20);
    }

    // Pie de página
    function Footer() {
        // Posición: a 1,5 cm del final
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        // Número de página
        $this->Cell(0, 10, 'Gracias por su preferencia - Pagina ' . $this->PageNo(), 0, 0, 'C');
    }
}

// Instanciación y configuración del documento PDF
$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// --- SECCIÓN: DATOS DE LA EMPRESA ---
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Gestion Hotel Pro', 0, 1, 'C');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, 'Calle Falsa 123, Ciudad Escolar', 0, 1, 'C');
$pdf->Cell(0, 5, 'Tel: (555) 123-4567', 0, 1, 'C');
$pdf->Ln(10);

// --- SECCIÓN: DATOS DEL HUÉSPED ---
$pdf->SetFillColor(200, 220, 255); // Color de fondo (Azul claro)
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'INFORMACION DEL HUESPED', 1, 1, 'L', true);
$pdf->SetFont('Arial', '', 11);

// Celdas de información del cliente
$pdf->Cell(40, 8, 'Cliente:', 1);
$pdf->Cell(0, 8, utf8_decode($reserva['cli_nombre'] . ' ' . $reserva['cli_apellido']), 1, 1);
$pdf->Cell(40, 8, 'Documento:', 1);
$pdf->Cell(0, 8, $reserva['documento'], 1, 1);
$pdf->Ln(5);

// --- SECCIÓN: DETALLES DE ALOJAMIENTO ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'DETALLES DE ALOJAMIENTO', 1, 1, 'L', true);
$pdf->SetFont('Arial', '', 11);

// Información de la reserva
$pdf->Cell(40, 8, 'Folio Reserva:', 1);
$pdf->Cell(55, 8, $reserva['codigo'] ?? $reserva['id_reserva'], 1);
$pdf->Cell(40, 8, 'Habitacion:', 1);
$pdf->Cell(0, 8, utf8_decode($reserva['num_habitacion'] . ' (' . $reserva['categoria'] . ')'), 1, 1);

// Fechas
$pdf->Cell(40, 8, 'Entrada:', 1);
$pdf->Cell(55, 8, date('d/m/Y', strtotime($reserva['fecha_entrada'])), 1);
$pdf->Cell(40, 8, 'Salida:', 1);
$pdf->Cell(0, 8, date('d/m/Y', strtotime($reserva['fecha_salida'])), 1, 1);

// Costo base de la habitación
$pdf->Cell(135, 8, 'Costo Alojamiento:', 1, 0, 'R');
$pdf->Cell(0, 8, '$ ' . number_format($reserva['total_habitacion'], 2), 1, 1, 'R');

$pdf->Ln(5);

// --- SECCIÓN: CONSUMOS ADICIONALES (Condicional) ---
if (!empty($consumos)) {
    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(0, 10, 'CONSUMOS ADICIONALES', 1, 1, 'L', true);
    
    // Encabezados de la tabla de consumos
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(100, 8, 'Servicio / Producto', 1);
    $pdf->Cell(35, 8, 'Cantidad', 1, 0, 'C');
    $pdf->Cell(0, 8, 'Subtotal', 1, 1, 'R');
    
    // Iteración de items
    $pdf->SetFont('Arial', '', 10);
    foreach ($consumos as $c) {
        $pdf->Cell(100, 7, utf8_decode($c['nombre']), 1);
        $pdf->Cell(35, 7, $c['cantidad'], 1, 0, 'C');
        $pdf->Cell(0, 7, '$ ' . number_format($c['total_consumo'], 2), 1, 1, 'R');
    }
    
    // Subtotal de Extras
    $pdf->SetFont('Arial', 'B', 11);
    $pdf->Cell(135, 8, 'Total Extras:', 1, 0, 'R');
    $pdf->Cell(0, 8, '$ ' . number_format($total_extras, 2), 1, 1, 'R');
    $pdf->Ln(5);
}

// --- SECCIÓN: TOTALES FINALES ---
$pdf->Ln(5);
$pdf->SetFont('Arial', 'B', 14);
$pdf->SetFillColor(50, 205, 50); // Verde (Estilo financiero)
$pdf->SetTextColor(255, 255, 255); // Texto blanco para contraste
$pdf->Cell(135, 12, 'GRAN TOTAL A PAGAR:', 1, 0, 'R', true);
$pdf->Cell(0, 12, '$ ' . number_format($gran_total, 2), 1, 1, 'R', true);

// Restaurar colores por defecto para textos posteriores
$pdf->SetTextColor(0, 0, 0);
$pdf->Ln(10);

// Estado de la reserva
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 10, 'Estado de la reserva: ' . strtoupper($reserva['estado']), 0, 1, 'C');

// Salida del documento al navegador
$pdf->Output();
?>