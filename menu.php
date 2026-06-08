<?php
/**
 * Menú de navegación - Bootstrap 5
 */
?>
<nav class="navbar navbar-expand-lg navbar-dark fixed-top" style="background-color: #004993;">  
    <div class="container-fluid">
        <a class="navbar-brand" href="index.php">🏥 Historia Clínica</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link active" href="index.php">Inicio</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#">Estadísticas</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="javascript:void(0)" onclick="exportarDatos()">📥 Exportar Backup</a>
                </li>
            </ul>
            <span class="navbar-text text-white">
                👤 <?php echo $_SESSION['nombre'] ?? 'Usuario'; ?>
            </span>
        </div>
    </div>
</nav>