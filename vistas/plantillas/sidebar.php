<nav id="sidebar">
    <div class="sidebar-header">
        <h3><i class="fa-solid fa-hotel"></i> Hotel Mgr</h3>
        <div class="small mt-2">
            Hola, <?php echo isset($_SESSION['usuario_nombre']) ? $_SESSION['usuario_nombre'] : 'Invitado'; ?>
        </div>
    </div>

    <ul class="list-unstyled components">
        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'dashboard') ? 'active' : ''; ?>">
            <a href="index.php?pagina=dashboard">
                <i class="fa-solid fa-chart-line me-2"></i> Dashboard
            </a>
        </li>

        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'reservas') ? 'active' : ''; ?>">
            <a href="index.php?pagina=reservas">
                <i class="fa-solid fa-calendar-check me-2"></i> Reservas
            </a>
        </li>

        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'habitaciones') ? 'active' : ''; ?>">
            <a href="index.php?pagina=habitaciones">
                <i class="fa-solid fa-bed me-2"></i> Habitaciones
            </a>
        </li>

        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'clientes') ? 'active' : ''; ?>">
            <a href="index.php?pagina=clientes">
                <i class="fa-solid fa-users me-2"></i> Clientes
            </a>
        </li>
        
        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'consumos') ? 'active' : ''; ?>">
            <a href="index.php?pagina=consumos">
                <i class="fa-solid fa-champagne-glasses me-2"></i> Consumos
            </a>
        </li>

        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'servicios') ? 'active' : ''; ?>">
            <a href="index.php?pagina=servicios">
                <i class="fa-solid fa-utensils me-2"></i> Catálogo Servicios
            </a>
        </li>

        <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'mantenimiento') ? 'active' : ''; ?>">
            <a href="index.php?pagina=mantenimiento">
                <i class="fa-solid fa-screwdriver-wrench me-2"></i> Mantenimiento
            </a>
        </li>

        <?php if(isset($_SESSION['usuario_rol']) && $_SESSION['usuario_rol'] === 'admin'): ?>
            
            <hr class="sidebar-divider my-2 text-light opacity-25">
            
            <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'usuarios') ? 'active' : ''; ?>">
                <a href="index.php?pagina=usuarios">
                    <i class="fa-solid fa-user-shield me-2"></i> Usuarios
                </a>
            </li>

            <li class="<?php echo (isset($_GET['pagina']) && $_GET['pagina'] == 'reportes') ? 'active' : ''; ?>">
                <a href="index.php?pagina=reportes">
                    <i class="fa-solid fa-file-pdf me-2"></i> Reportes
                </a>
            </li>
        <?php endif; ?>
    </ul>

    <ul class="list-unstyled CTAs">
        <li>
            <a href="index.php?pagina=logout" class="text-danger">
                <i class="fa-solid fa-right-from-bracket me-2"></i> Cerrar Sesión
            </a>
        </li>
    </ul>
</nav>

<div id="content">
    
    <nav class="navbar navbar-expand-lg navbar-light bg-light mb-4 rounded shadow-sm">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <?php 
                    $pag = isset($_GET['pagina']) ? ucfirst($_GET['pagina']) : 'Dashboard';
                    echo $pag; 
                ?>
            </span>
            
            <span class="text-muted">
                <i class="fa-regular fa-calendar me-1"></i>
                <?php echo date('d/m/Y'); ?>
            </span>
        </div>
    </nav>