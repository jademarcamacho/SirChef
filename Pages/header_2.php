<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="../styles/header_2.css" />
</head>
</html><header class="bohemian-header">
  <nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">

      <a class="navbar-brand brand-animated" href="dashboard.php">
        <span class="brand-icon"><i class="fas fa-mortar-pestle"></i></span>
        <span class="brand-text">SirChef</span>
      </a>

      <!-- Search Bar -->
      <div class="nav-search mx-3">
        <i class="fas fa-search ns-icon"></i>
        <input type="text" id="navSearchInput" placeholder="Find recipe…" autocomplete="off"/>
      </div>

      <button class="navbar-toggler border-0" type="button"
        data-bs-toggle="collapse" data-bs-target="#dashNavbar"
        aria-controls="dashNavbar" aria-expanded="false" aria-label="Toggle navigation">
        <span style="color:white;font-size:1.4rem;"><i class="fas fa-bars"></i></span>
      </button>

      <div class="collapse navbar-collapse justify-content-end" id="dashNavbar">
        <ul class="navbar-nav align-items-center me-3">
          <li class="nav-item">
            <a class="nav-link active" onclick="setActiveTab(this); showPage('home')">
              <i class="fas fa-home"></i> Home
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" onclick="setActiveTab(this); showPage('explore')">
              <i class="fas fa-compass"></i> Explore
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" onclick="setActiveTab(this); showPage('trending')">
              <i class="fas fa-fire"></i> Trending
            </a>
          </li>
          <li class="nav-item">
            <a class="nav-link" onclick="setActiveTab(this); showPage('saved')">
              <i class="fas fa-bookmark"></i> Saved
            </a>
          </li>
        </ul>

        <!-- User Badge -->
        <div class="dash-user-badge me-2" onclick="openModal('profileModal')" title="View Profile">
          <div class="dash-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
          <span class="badge-name"><?= htmlspecialchars($userName) ?></span>
        </div>

        <a href="logout.php" class="btn-header-auth btn-header-login">
          <i class="fas fa-sign-out-alt"></i> <span class="logout-text">Logout</span>
        </a>
      </div>

    </div>
  </nav>
</header>