<div id="sidebar">
    <div>
        <h4 class="text-center mb-4">Gestion CPG Gafsa</h4>
        <a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
        <a href="famille.php" class="<?= basename($_SERVER['PHP_SELF']) == 'famille.php' ? 'active' : '' ?>"><i class="fas fa-layer-group"></i> Familles</a>
        <a href="engin.php" class="<?= basename($_SERVER['PHP_SELF']) == 'engin.php' ? 'active' : '' ?>"><i class="fas fa-truck"></i> Engins</a>
         <a href="siege.php" class="<?= basename($_SERVER['PHP_SELF']) == 'siege.php' ? 'active' : '' ?>">
            <i class="fas fa-chair"></i> Sièges
        </a>
        
        <a href="utilisateurs.php" class="<?= basename($_SERVER['PHP_SELF']) == 'utilisateurs.php' ? 'active' : '' ?>"><i class="fas fa-users"></i> Utilisateurs</a>
        <a href="produits.php" class="<?= basename($_SERVER['PHP_SELF']) == 'produits.php' ? 'active' : '' ?>"><i class="fas fa-box"></i> Produits</a>
        <a href="analyses.php" class="<?= basename($_SERVER['PHP_SELF']) == 'analyses.php' ? 'active' : '' ?>"><i class="fas fa-vial"></i> Échantillons</a>
        <a href="resultat.php" class="<?= basename($_SERVER['PHP_SELF']) == 'resultat.php' ? 'active' : '' ?>"><i class="fas fa-chart-line"></i> Résultats</a>
        
        <!-- Bouton logout -->
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
    </div>

    <button id="sidebarCloseBtn" aria-label="Fermer menu" title="Fermer menu">
        <i class="fas fa-xmark"></i>
    </button>
</div>

<button id="sidebarOpenBtn" aria-label="Ouvrir menu" title="Ouvrir menu">
    <i class="fas fa-bars"></i>
</button>
