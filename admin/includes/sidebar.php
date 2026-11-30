<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">

    <!-- Sidebar - Brand -->
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="index.php">
        <div class="sidebar-brand-icon">
            <i class="fas fa-film"></i>
        </div>
        <div class="sidebar-brand-text mx-3">Movie Admin</div>
    </a>

    <!-- Divider -->
    <hr class="sidebar-divider my-0">

    <!-- Nav Item - Dashboard -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="index.php">
            <i class="fas fa-fw fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Heading -->
    <div class="sidebar-heading">
        Content Management
    </div>

    <!-- Nav Item - Movies -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'movies.php' || basename($_SERVER['PHP_SELF']) == 'add_movie.php' || basename($_SERVER['PHP_SELF']) == 'edit_movie.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="movies.php">
            <i class="fas fa-fw fa-film"></i>
            <span>Movies</span>
        </a>
    </li>

    <!-- Nav Item - Theaters -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'theaters.php' || basename($_SERVER['PHP_SELF']) == 'add_theater.php' || basename($_SERVER['PHP_SELF']) == 'edit_theater.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="theaters.php">
            <i class="fas fa-fw fa-building"></i>
            <span>Theaters</span>
        </a>
    </li>

    <!-- Nav Item - Showtimes -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'showtimes.php' || basename($_SERVER['PHP_SELF']) == 'add_showtime.php' || basename($_SERVER['PHP_SELF']) == 'edit_showtime.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="showtimes.php">
            <i class="fas fa-fw fa-clock"></i>
            <span>Showtimes</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider">

    <!-- Heading -->
    <div class="sidebar-heading">
        Bookings
    </div>

    <!-- Nav Item - Bookings -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'bookings.php' || basename($_SERVER['PHP_SELF']) == 'view_booking.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="bookings.php">
            <i class="fas fa-fw fa-ticket-alt"></i>
            <span>Bookings</span>
        </a>
    </li>

    <!-- Nav Item - Reports -->
    <li class="nav-item <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
        <a class="nav-link" href="reports.php">
            <i class="fas fa-fw fa-chart-bar"></i>
            <span>Reports</span>
        </a>
    </li>

    <!-- Divider -->
    <hr class="sidebar-divider d-none d-md-block">

    <!-- Sidebar Toggler (Sidebar) -->
    <div class="text-center d-none d-md-inline">
        <button class="rounded-circle border-0" id="sidebarToggle"></button>
    </div>

    <!-- Logout -->
    <li class="nav-item mt-auto">
        <a class="nav-link" href="logout.php">
            <i class="fas fa-fw fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </li>

</ul> 