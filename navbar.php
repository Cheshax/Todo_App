<nav class="sidebar d-flex flex-column">
	<div class="px-3 d-flex flex-column h-100">
		<div class="d-flex justify-content-between align-items-center mb-3 sidebar-header">
			<a class="navbar-brand text-white sidebar-brand" href="dashboard.php"><strong>Task Me Daddy</strong></a>
			<button id="sidebarCollapseBtn" class="btn btn-sm btn-outline-light sidebar-collapse-btn" aria-label="Toggle sidebar">
				<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" style="display:none;" class="collapse-icon"><path fill="currentColor" fill-rule="evenodd" d="M9.293 7.293a1 1 0 0 1 1.414 0l4 4a1 1 0 0 1 0 1.414l-4 4a1 1 0 0 1-1.414-1.414L12.586 12L9.293 8.707a1 1 0 0 1 0-1.414" clip-rule="evenodd"/></svg>
				<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" class="expand-icon"><path fill="currentColor" fill-rule="evenodd" d="M14.707 7.293a1 1 0 0 1 0 1.414L11.414 12l3.293 3.293a1 1 0 0 1-1.414 1.414l-4-4a1 1 0 0 1 0-1.414l4-4a1 1 0 0 1 1.414 0" clip-rule="evenodd"/></svg>
			</button>
		</div>

		<ul class="nav nav-pills flex-column mb-auto px-1 sidebar-nav">
			<li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
			<li class="nav-item"><a class="nav-link" href="analytics.php">Analytics</a></li>
			<li class="nav-item"><a class="nav-link" href="profile.php">Profile</a></li>
			<li class="nav-item"><a class="nav-link" href="categories.php">Categories</a></li>
			<li class="nav-item"><a class="nav-link" href="todos.php">Tasks</a></li>
		</ul>
	</div>

	<div class="p-2 border-top d-flex gap-2 justify-content-center sidebar-footer">
		<button id="themeToggle" class="btn btn-sm btn-outline-light theme-toggle-btn" aria-label="Toggle theme" title="Toggle dark/light">
			<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" class="moon-icon"><path fill="currentColor" d="M9.272 2.406a1 1 0 0 0-1.23-1.355C6.59 1.535 5.432 2.488 4.37 3.55a11.4 11.4 0 0 0 0 16.182c4.518 4.519 11.51 4.261 15.976-.205c1.062-1.062 2.014-2.22 2.498-3.673A1 1 0 0 0 21.55 14.6c-3.59 1.322-7.675.734-10.433-2.025C8.35 9.808 7.788 5.744 9.272 2.406"/></svg>
			<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" style="display:none;" class="sun-icon"><g fill="none"><g clip-path="url(#SVGXv8lpc2Y)"><path stroke="currentColor" stroke-linecap="round" stroke-miterlimit="10" stroke-width="1.5" d="M3 12H1m22 0h-2m-9 9v2m0-22v2M5.636 18.364l-1.414 1.414M19.778 4.222l-1.414 1.414m-12.728 0L4.222 4.222m15.556 15.556l-1.414-1.414M18 12a6 6 0 1 1-12 0a6 6 0 0 1 12 0Z"/></g><defs><clipPath id="SVGXv8lpc2Y"><path fill="#fff" d="M0 0h24v24H0z"/></clipPath></defs></g></svg>
		</button>
		<a href="logout.php" class="btn btn-outline-light btn-sm sidebar-logout">Logout</a>
	</div>
</nav>