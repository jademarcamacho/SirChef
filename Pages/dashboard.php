<?php
session_start();
require_once "db.php";
require_once "helpers.php";
require_login();

$uid = current_user_id();
$userName = $_SESSION["user_name"] ?? "Chef";
function dashboard_ini_bytes(string $value): int {
    $value = trim($value);
    if ($value === "") {
        return 0;
    }
    $unit = strtolower($value[strlen($value) - 1]);
    $bytes = (float) $value;
    if ($unit === "g") {
        $bytes *= 1024;
    }
    if ($unit === "g" || $unit === "m") {
        $bytes *= 1024;
    }
    if ($unit === "g" || $unit === "m" || $unit === "k") {
        $bytes *= 1024;
    }
    return (int) $bytes;
}
function dashboard_human_bytes(int $bytes): string {
    return $bytes >= 1024 * 1024 ? round($bytes / 1024 / 1024) . "MB" : round($bytes / 1024) . "KB";
}
$uploadLimits = array_filter([
    dashboard_ini_bytes((string) ini_get("post_max_size")),
    dashboard_ini_bytes((string) ini_get("upload_max_filesize")),
    50 * 1024 * 1024
]);
$shareUploadLimitBytes = min($uploadLimits);
$shareUploadLimitLabel = dashboard_human_bytes($shareUploadLimitBytes);

$feedSql = "
SELECT 'recipe' item_type, r.id, r.title, r.description content, r.image, 'image' media_type, r.duration_minutes, r.difficulty, r.cuisine, r.created_at, u.id author_id, COALESCE(u.first_name,'SirChef') first_name, COALESCE(u.last_name,'') last_name
FROM recipes r
LEFT JOIN users u ON u.id=r.user_id
WHERE r.status='published'
UNION ALL
SELECT 'post', p.id, 'Kitchen Thought', p.content, pm.media_path, pm.media_type, NULL, NULL, NULL, p.created_at, u.id, u.first_name, u.last_name
FROM user_posts p
JOIN users u ON u.id=p.user_id
LEFT JOIN post_media pm ON pm.post_id=p.id
ORDER BY created_at DESC
LIMIT 20";
$feed = $conn->query($feedSql)->fetch_all(MYSQLI_ASSOC);
$followersCount = (int) ($conn->query("SELECT COUNT(*) total FROM follows WHERE following_id=$uid")->fetch_assoc()["total"] ?? 0);
$followingCount = (int) ($conn->query("SELECT COUNT(*) total FROM follows WHERE follower_id=$uid")->fetch_assoc()["total"] ?? 0);
$saved = $conn->query("SELECT r.* FROM saved_recipes s JOIN recipes r ON r.id=s.recipe_id WHERE s.user_id=$uid ORDER BY s.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$favorites = $conn->query("SELECT r.* FROM favorites f JOIN recipes r ON r.id=f.recipe_id WHERE f.user_id=$uid ORDER BY f.created_at DESC LIMIT 6")->fetch_all(MYSQLI_ASSOC);
$suggested = $conn->query("SELECT u.id, u.first_name, u.last_name, u.bio, EXISTS(SELECT 1 FROM follows f WHERE f.follower_id=$uid AND f.following_id=u.id) is_following FROM users u WHERE u.id <> $uid ORDER BY u.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$searched = $conn->query("SELECT * FROM recipes WHERE status='published' ORDER BY search_count DESC, created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$favorited = $conn->query("SELECT r.*, COUNT(f.id) total FROM recipes r LEFT JOIN favorites f ON f.recipe_id=r.id WHERE r.status='published' GROUP BY r.id ORDER BY total DESC, r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
$liked = $conn->query("SELECT r.*, COUNT(l.id) total FROM recipes r LEFT JOIN likes l ON l.recipe_id=r.id WHERE r.status='published' GROUP BY r.id ORDER BY total DESC, r.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | SirChef</title>
  <link rel="stylesheet" href="../styles/main.css">
  <link rel="stylesheet" href="../styles/dashboard.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Poppins:wght@300;400;500;600&family=Quicksand:wght@500;600;700&display=swap" rel="stylesheet">
</head>
<body class="dash-body">
<header class="bohemian-header">
  <nav class="navbar navbar-expand-lg">
    <div class="container-fluid px-4">
      <a class="navbar-brand brand-animated" href="dashboard.php"><span class="brand-icon"><i class="fas fa-mortar-pestle"></i></span><span class="brand-text">SirChef</span></a>
      <div class="nav-search mx-3"><i class="fas fa-bowl-food ns-icon"></i><input type="text" id="navSearchInput" placeholder="Search recipes..." autocomplete="off"></div>
      <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#dashNavbar"><span style="color:white;font-size:1.4rem;"><i class="fas fa-bars"></i></span></button>
      <div class="collapse navbar-collapse justify-content-end" id="dashNavbar">
        <ul class="navbar-nav align-items-center me-3">
          <li class="nav-item"><a class="nav-link active" href="#feed"><i class="fas fa-home"></i> Home</a></li>
          <li class="nav-item"><a class="nav-link" href="#saved"><i class="fas fa-bookmark"></i> Saved</a></li>
          <li class="nav-item"><a class="nav-link" href="profile.php"><i class="fas fa-user"></i> Profile</a></li>
          <li class="nav-item"><a class="nav-link" href="settings.php"><i class="fas fa-gear"></i> Settings</a></li>
          <li class="nav-item"><button class="mode-toggle" id="modeToggle"><i class="fas fa-moon"></i></button></li>
        </ul>
        <div class="dash-user-badge"><div class="dash-avatar"><?= e(strtoupper(substr($userName,0,1))) ?></div><span><?= e($userName) ?></span></div>
        <a href="logout.php" class="btn-header-auth btn-header-login ms-2"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </div>
    </div>
  </nav>
</header>

<main class="dash-grid">
  <aside class="dash-panel left-panel">
    <div class="profile-card compact">
      <div class="profile-avatar-lg"><?= e(strtoupper(substr($userName,0,1))) ?></div>
      <h2><?= e($userName) ?></h2>
      <p>@<?= e(strtolower(preg_replace('/\s+/', '', $userName))) ?></p>
      <div class="profile-stats compact-stats">
        <div class="pstat"><span class="pstat-num"><?= $followersCount ?></span><span class="pstat-lbl">Followers</span></div>
        <div class="pstat"><span class="pstat-num"><?= $followingCount ?></span><span class="pstat-lbl">Following</span></div>
      </div>
    </div>
    <button class="btn-share w-100" data-bs-toggle="modal" data-bs-target="#shareModal"><i class="fas fa-plus"></i> Share</button>
    <a class="side-link" href="profile.php"><i class="fas fa-user"></i> My Profile</a>
    <a class="side-link" href="chat.php"><i class="fas fa-message"></i> Messages</a>
    <a class="side-link" href="settings.php"><i class="fas fa-gear"></i> Account Settings</a>
  </aside>

  <section class="feed-scroll" id="feed">
    <div class="composer-mini fb-composer">
      <div class="composer-top">
        <div class="composer-avatar"><?= e(strtoupper(substr($userName,0,1))) ?></div>
        <button class="composer-prompt" type="button" data-bs-toggle="modal" data-bs-target="#shareModal" data-share-target="#thoughtPane">What's cooking, <?= e($userName) ?>?</button>
      </div>
      <div class="composer-actions">
        <button class="composer-action photo" type="button" data-bs-toggle="modal" data-bs-target="#shareModal" data-share-target="#thoughtPane"><i class="fas fa-image"></i><span>Photo</span></button>
        <button class="composer-action video" type="button" data-bs-toggle="modal" data-bs-target="#shareModal" data-share-target="#thoughtPane"><i class="fas fa-video"></i><span>Video</span></button>
        <button class="composer-action recipe" type="button" data-bs-toggle="modal" data-bs-target="#shareModal" data-share-target="#recipePane"><i class="fas fa-utensils"></i><span>Recipe</span></button>
      </div>
    </div>
    <?php foreach ($feed as $item): ?>
      <article class="feed-post" data-title="<?= e(strtolower($item["title"])) ?>">
        <div class="post-header"><a class="post-av" href="<?= $item["author_id"] ? "profile.php?id=".(int)$item["author_id"] : "profile.php" ?>"><?= e(strtoupper(substr($item["first_name"],0,1))) ?></a><div class="post-meta"><a class="post-author" href="<?= $item["author_id"] ? "profile.php?id=".(int)$item["author_id"] : "profile.php" ?>"><?= e(trim($item["first_name"]." ".$item["last_name"])) ?></a><div class="post-time"><?= e(date("M j, Y", strtotime($item["created_at"]))) ?><?= $item["item_type"]==="recipe" ? " · ".(int)$item["duration_minutes"]." mins · ".e($item["difficulty"])." · ".e($item["cuisine"]) : "" ?></div></div><span class="post-badge"><?= e($item["item_type"]) ?></span></div>
        <div class="post-body"><div class="post-recipe-title"><?= e($item["title"]) ?></div><div class="post-caption"><?= e($item["content"]) ?></div></div>
        <?php if ($item["image"]): ?>
          <div class="post-image-wrap">
            <?php if (($item["media_type"] ?? "image") === "video"): ?>
              <?php
                $videoExt = strtolower(pathinfo(parse_url($item["image"], PHP_URL_PATH) ?? "", PATHINFO_EXTENSION));
                $videoType = $videoExt === "webm" ? "video/webm" : ($videoExt === "mov" ? "video/quicktime" : "video/mp4");
              ?>
              <video class="post-image-real post-video" controls preload="metadata">
                <source src="<?= e($item["image"]) ?>" type="<?= e($videoType) ?>">
              </video>
            <?php else: ?>
              <img class="post-image-real" src="<?= e($item["image"]) ?>" alt="<?= e($item["title"]) ?>">
            <?php endif; ?>
            <?php if ($item["item_type"]==="recipe"): ?>
              <span class="post-image-tag"><?= e($item["cuisine"]) ?></span>
              <span class="post-image-pill"><span class="post-image-pill-dot"></span><?= (int)$item["duration_minutes"] ?> mins &middot; <?= e($item["difficulty"]) ?></span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
        <div class="post-footer">
          <button class="post-action ajax-action" data-action="like" data-type="<?= $item["item_type"] ?>" data-id="<?= (int)$item["id"] ?>"><i class="far fa-heart"></i> Like</button>
          <?php if ($item["item_type"]==="recipe"): ?>
            <button class="post-action ajax-action" data-action="favorite" data-type="recipe" data-id="<?= (int)$item["id"] ?>"><i class="far fa-star"></i> Favorite</button>
            <button class="post-action ajax-action" data-action="save" data-type="recipe" data-id="<?= (int)$item["id"] ?>"><i class="far fa-bookmark"></i> Save</button>
            <a class="post-action" target="_blank" href="recipe_detail.php?id=<?= (int)$item["id"] ?>"><i class="fas fa-up-right-from-square"></i> Open</a>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>

  <aside class="right-scroll">
    <section class="dash-panel kitchen-panel kitchen-widget">
      <div class="kitchen-header-row">
        <div class="kitchen-icon-box"><i class="fas fa-basket-shopping"></i></div>
        <div class="kitchen-titles">
          <div class="kitchen-widget-title">What's in Your Kitchen?</div>
          <div class="kitchen-widget-sub">Add ingredients and find matching recipes.</div>
        </div>
      </div>
      <div class="kitchen-input-row"><input class="kitchen-input" id="kitchenInput" placeholder="egg, rice, garlic"><button class="btn-add-ing" id="kitchenAdd" type="button"><i class="fas fa-plus"></i></button></div>
      <div class="kitchen-hint">Ingredients</div>
      <div id="kitchenChips" class="ingredients-chips kitchen-chips"></div>
      <button class="btn-find-recipes" id="kitchenFind"><i class="fas fa-utensils"></i> Find Recipes</button>
      <div id="kitchenResults"></div>
    </section>

    <section class="dash-panel" id="saved"><h3><i class="fas fa-bookmark"></i> Saved Recipes</h3><?php foreach($saved as $r): ?><a class="mini-recipe" target="_blank" href="recipe_detail.php?id=<?= (int)$r["id"] ?>"><img src="<?= e($r["image"]) ?>"><span><?= e($r["title"]) ?></span></a><?php endforeach; ?><?php if(!$saved): ?><p class="muted">No saved recipes yet.</p><?php endif; ?></section>
    <section class="dash-panel"><h3><i class="fas fa-star"></i> Favorites</h3><?php foreach($favorites as $r): ?><a class="mini-recipe" target="_blank" href="recipe_detail.php?id=<?= (int)$r["id"] ?>"><img src="<?= e($r["image"]) ?>"><span><?= e($r["title"]) ?></span></a><?php endforeach; ?><?php if(!$favorites): ?><p class="muted">No favorites yet.</p><?php endif; ?></section>
    <section class="dash-panel"><h3><i class="fas fa-fire"></i> Trending</h3><div class="trend-tabs"><button data-tab="searched" class="active">Searched</button><button data-tab="favorited">Favorited</button><button data-tab="liked">Liked</button></div><?php $sets=["searched"=>$searched,"favorited"=>$favorited,"liked"=>$liked]; foreach($sets as $key=>$set): ?><div class="trend-set <?= $key==='searched'?'active':'' ?>" id="trend-<?= $key ?>"><?php foreach($set as $r): ?><a class="mini-recipe" target="_blank" href="recipe_detail.php?id=<?= (int)$r["id"] ?>"><img src="<?= e($r["image"]) ?>"><span><?= e($r["title"]) ?></span></a><?php endforeach; ?></div><?php endforeach; ?></section>
    <section class="dash-panel"><h3><i class="fas fa-user-plus"></i> Chefs to Follow</h3><?php foreach($suggested as $u): ?><div class="suggest-item"><a class="suggest-av" href="profile.php?id=<?= (int)$u["id"] ?>"><?= e(strtoupper(substr($u["first_name"],0,1))) ?></a><div class="suggest-info"><a class="suggest-name" href="profile.php?id=<?= (int)$u["id"] ?>"><?= e($u["first_name"]." ".$u["last_name"]) ?></a><div class="suggest-tag"><?= e($u["bio"] ?: "Home cook") ?></div></div><button class="btn-follow ajax-follow <?= (int)$u["is_following"] ? "following" : "" ?>" data-id="<?= (int)$u["id"] ?>"><?= (int)$u["is_following"] ? "Following" : "Follow" ?></button></div><?php endforeach; ?></section>
  </aside>
</main>

<div class="modal fade" id="shareModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content share-modal">
      <div class="modal-frame">
        <div class="modal-frame-dots"><span></span><span></span><span></span></div>
        <div class="modal-box">
          <div class="modal-header">
            <h2><i class="fas fa-paper-plane"></i> Share to SirChef</h2>
            <button class="modal-close" type="button" data-bs-dismiss="modal" aria-label="Close"><i class="fas fa-xmark"></i></button>
          </div>
          <div class="modal-tabs">
            <button class="modal-tab active" type="button" data-bs-toggle="pill" data-bs-target="#thoughtPane" aria-selected="true">Thought/Post</button>
            <button class="modal-tab" type="button" data-bs-toggle="pill" data-bs-target="#recipePane" aria-selected="false">Recipe</button>
          </div>
          <div class="modal-body">
            <div class="tab-content">
              <form class="tab-pane fade show active" id="thoughtPane" enctype="multipart/form-data">
                <input type="hidden" name="action" value="share_post">
                <div class="post-create-head">
                  <div class="composer-avatar"><?= e(strtoupper(substr($userName,0,1))) ?></div>
                  <div>
                    <strong><?= e($userName) ?></strong>
                    <span>Share with the SirChef feed</span>
                  </div>
                </div>
                <textarea id="postContent" name="content" class="thought-textarea" rows="5" placeholder="What's cooking, <?= e($userName) ?>?"></textarea>
                <input id="postMediaInput" type="file" name="media" class="visually-hidden" accept="image/*,video/mp4,video/webm,video/quicktime,video/x-m4v">
                <div class="post-upload-actions">
                  <label class="post-upload-chip photo" for="postMediaInput" data-post-accept="image/*"><i class="fas fa-image"></i><span>Photo</span></label>
                  <label class="post-upload-chip video" for="postMediaInput" data-post-accept="video/mp4,video/webm,video/quicktime,video/x-m4v"><i class="fas fa-video"></i><span>Video</span></label>
                </div>
                <div id="postMediaPreview" class="post-media-preview" hidden></div>
                <div class="modal-footer">
                  <button class="btn-share" type="submit"><i class="fas fa-paper-plane"></i> Share Post</button>
                </div>
              </form>
              <form class="tab-pane fade" id="recipePane" enctype="multipart/form-data">
                <input type="hidden" name="action" value="share_recipe">
                <div class="modal-grid-3">
                  <div class="modal-field-group">
                    <label class="modal-field-label" for="recipeTitle">Recipe</label>
                    <input id="recipeTitle" class="modal-input" name="title" placeholder="Recipe title" required>
                  </div>
                  <div class="modal-field-group">
                    <label class="modal-field-label" for="recipeDuration">Mins</label>
                    <input id="recipeDuration" class="modal-input" name="duration" type="number" min="1" placeholder="30" required>
                  </div>
                  <div class="modal-field-group">
                    <label class="modal-field-label" for="recipeDifficulty">Level</label>
                    <select id="recipeDifficulty" class="modal-select" name="difficulty" required>
                      <option value="">Pick</option>
                      <option>Easy</option>
                      <option>Medium</option>
                      <option>Hard</option>
                    </select>
                  </div>
                </div>
                <div class="modal-grid-2">
                  <div class="modal-field-group">
                    <label class="modal-field-label" for="recipeCuisine">Cuisine</label>
                    <input id="recipeCuisine" class="modal-input" name="cuisine" placeholder="Cuisine type" required>
                  </div>
                  <div class="modal-field-group">
                    <label class="modal-field-label" for="recipeTutorial">Tutorial</label>
                    <input id="recipeTutorial" class="modal-input" name="youtube_url" placeholder="YouTube/tutorial link">
                  </div>
                </div>
                <label class="modal-field-label" for="recipeIngredients">Ingredients</label>
                <textarea id="recipeIngredients" class="modal-textarea" name="ingredients" rows="3" placeholder="Ingredients separated by comma or new line" required></textarea>
                <label class="modal-field-label" for="recipeInstructions">Instructions</label>
                <textarea id="recipeInstructions" class="modal-textarea" name="instructions" rows="4" placeholder="Instructions" required></textarea>
                <label class="file-upload-row">
                  <span class="file-upload-icon"><i class="fas fa-camera"></i></span>
                  <span class="file-upload-text">Add recipe photo</span>
                  <input type="file" name="media" class="visually-hidden" accept="image/*">
                </label>
                <div class="modal-footer">
                  <button class="btn-share" type="submit"><i class="fas fa-utensils"></i> Share Recipe</button>
                </div>
              </form>
            </div>
            <div id="shareMsg" class="small mt-3"></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
const SHARE_UPLOAD_LIMIT=<?= (int) $shareUploadLimitBytes ?>;
const SHARE_UPLOAD_LIMIT_LABEL=<?= json_encode($shareUploadLimitLabel) ?>;
const modeToggle=document.getElementById('modeToggle');
const modeIcon=modeToggle?modeToggle.querySelector('i'):null;
function storageGet(key){try{return localStorage.getItem(key);}catch(e){return null;}}
function storageSet(key,value){try{localStorage.setItem(key,value);}catch(e){}}
function setDashboardMode(isDark){
  document.body.classList.toggle('soft-dark',isDark);
  if(modeIcon)modeIcon.className=isDark?'fas fa-sun':'fas fa-moon';
  if(modeToggle)modeToggle.setAttribute('aria-label',isDark?'Switch to light mode':'Switch to dark mode');
  storageSet('sirchef-dashboard-mode',isDark?'dark':'light');
}
setDashboardMode(storageGet('sirchef-dashboard-mode')==='dark');
if(modeToggle)modeToggle.addEventListener('click',()=>setDashboardMode(!document.body.classList.contains('soft-dark')));
document.getElementById('navSearchInput').addEventListener('input',e=>{const q=e.target.value.toLowerCase();document.querySelectorAll('.feed-post').forEach(p=>p.style.display=p.dataset.title.includes(q)?'':'none');});
function ajax(fd){
  return fetch('backend.php',{method:'POST',body:fd})
    .then(r=>r.text())
    .then(text=>{
      try{return JSON.parse(text);}
      catch(e){
        const start=text.indexOf('{');
        const end=text.lastIndexOf('}');
        if(start!==-1&&end>start){
          try{return JSON.parse(text.slice(start,end+1));}catch(ignore){}
        }
        const plain=text.replace(/<[^>]*>/g,' ').replace(/\s+/g,' ').trim();
        const tooLarge=plain.match(/exceeds the limit of\s+([0-9A-Za-z.]+)/i);
        if(tooLarge)return {success:false,message:`That video is too large for the current server limit (${tooLarge[1]}).`};
        return {success:false,message:plain?plain.slice(0,220):'Request failed. Please refresh and try again.'};
      }
    })
    .catch(()=>({success:false,message:'Network error. Please try again.'}));
}
document.querySelectorAll('.ajax-action').forEach(btn=>btn.addEventListener('click',()=>{const fd=new FormData();fd.append('action',btn.dataset.action);fd.append('target_type',btn.dataset.type==='post'?'post':'recipe');fd.append('target_id',btn.dataset.id);ajax(fd).then(d=>{if(d.success){btn.classList.toggle('active',d.active);btn.querySelector('i').className=d.active?btn.querySelector('i').className.replace('far','fas'):btn.querySelector('i').className.replace('fas','far');}});}));
document.querySelectorAll('.ajax-follow').forEach(btn=>btn.addEventListener('click',()=>{const fd=new FormData();fd.append('action','follow');fd.append('following_id',btn.dataset.id);ajax(fd).then(d=>{if(d.success){btn.textContent=d.active?'Following':'Follow';btn.classList.toggle('following',d.active);}});}));
function activateShareTab(target){
  const modal=document.getElementById('shareModal');
  if(!target||!modal)return;
  modal.querySelectorAll('.modal-tab').forEach(btn=>{
    const active=btn.getAttribute('data-bs-target')===target;
    btn.classList.toggle('active',active);
    btn.setAttribute('aria-selected',active?'true':'false');
  });
  modal.querySelectorAll('.tab-pane').forEach(pane=>{
    const active='#'+pane.id===target;
    pane.classList.toggle('active',active);
    pane.classList.toggle('show',active);
  });
}
document.querySelectorAll('#shareModal .modal-tab').forEach(tabBtn=>tabBtn.addEventListener('click',()=>activateShareTab(tabBtn.getAttribute('data-bs-target'))));
document.querySelectorAll('[data-share-target]').forEach(btn=>btn.addEventListener('click',()=>activateShareTab(btn.dataset.shareTarget)));
const postMediaInput=document.getElementById('postMediaInput');
const postMediaPreview=document.getElementById('postMediaPreview');
let postPreviewUrl='';
function escHtml(value){return String(value).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));}
function clearPostMedia(){
  if(!postMediaInput||!postMediaPreview)return;
  postMediaInput.value='';
  if(postPreviewUrl){URL.revokeObjectURL(postPreviewUrl);postPreviewUrl='';}
  postMediaPreview.hidden=true;
  postMediaPreview.innerHTML='';
}
document.querySelectorAll('[data-post-accept]').forEach(label=>label.addEventListener('click',()=>{if(postMediaInput)postMediaInput.accept=label.dataset.postAccept;}));
if(postMediaInput){
  postMediaInput.addEventListener('change',()=>{
    if(postPreviewUrl){URL.revokeObjectURL(postPreviewUrl);postPreviewUrl='';}
    if(!postMediaPreview)return;
    const file=postMediaInput.files&&postMediaInput.files[0];
    if(!file){postMediaPreview.hidden=true;postMediaPreview.innerHTML='';return;}
    if(file.size>SHARE_UPLOAD_LIMIT){
      postMediaPreview.hidden=false;
      postMediaPreview.innerHTML=`<div class="post-media-error"><i class="fas fa-circle-exclamation"></i><span>${escHtml(file.name)} is too large. Choose a video under ${SHARE_UPLOAD_LIMIT_LABEL}.</span></div>`;
      postMediaInput.value='';
      return;
    }
    postPreviewUrl=URL.createObjectURL(file);
    const isVideo=file.type.startsWith('video/')||/\.(mp4|m4v|mov|webm)$/i.test(file.name);
    const media=isVideo?`<video controls preload="metadata" src="${postPreviewUrl}"></video>`:`<img src="${postPreviewUrl}" alt="">`;
    postMediaPreview.hidden=false;
    postMediaPreview.innerHTML=`${media}<div class="post-media-name"><i class="fas ${isVideo?'fa-video':'fa-image'}"></i><span>${escHtml(file.name)}</span><button type="button" id="clearPostMedia"><i class="fas fa-xmark"></i></button></div>`;
    document.getElementById('clearPostMedia').addEventListener('click',clearPostMedia);
  });
}
document.querySelectorAll('#thoughtPane,#recipePane').forEach(form=>form.addEventListener('submit',e=>{e.preventDefault();const msg=document.getElementById('shareMsg');const btn=form.querySelector('button[type="submit"]');const media=form.querySelector('input[type="file"]');const file=media&&media.files&&media.files[0];if(file&&file.size>SHARE_UPLOAD_LIMIT){if(msg)msg.textContent=`${file.name} is too large. Choose a file under ${SHARE_UPLOAD_LIMIT_LABEL}.`;return;}if(btn)btn.disabled=true;if(msg)msg.textContent='Sharing...';ajax(new FormData(form)).then(d=>{if(msg)msg.textContent=d.message||'';if(d.success){setTimeout(()=>location.reload(),800);return;}if(btn)btn.disabled=false;});}));
document.querySelectorAll('.trend-tabs button').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('.trend-tabs button').forEach(x=>x.classList.remove('active'));b.classList.add('active');document.querySelectorAll('.trend-set').forEach(s=>s.classList.remove('active'));document.getElementById('trend-'+b.dataset.tab).classList.add('active');}));
let kitchen=[];const chipBox=document.getElementById('kitchenChips');
/*
let kitchen=[];const chipBox=document.getElementById('kitchenChips');function renderKitchen(){chipBox.innerHTML=kitchen.map(i=>`<span class="ingredient-tag">${i}<button onclick="kitchen=kitchen.filter(x=>x!=='${i}');renderKitchen()">×</button></span>`).join('');}
*/
document.getElementById('kitchenAdd').addEventListener('click',()=>{const i=document.getElementById('kitchenInput').value.trim().toLowerCase();if(i&&!kitchen.includes(i))kitchen.push(i);document.getElementById('kitchenInput').value='';renderKitchen();});
function renderKitchen(){chipBox.innerHTML='';kitchen.forEach((item,index)=>{const chip=document.createElement('span');chip.className='ing-chip';const dot=document.createElement('span');dot.className='chip-dot c'+(index%4);const text=document.createElement('span');text.textContent=item;const remove=document.createElement('button');remove.type='button';remove.className='chip-remove';remove.textContent='x';remove.addEventListener('click',()=>{kitchen=kitchen.filter((_,i)=>i!==index);renderKitchen();});chip.append(dot,text,remove);chipBox.appendChild(chip);});}
document.getElementById('kitchenInput').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();document.getElementById('kitchenAdd').click();}});
document.getElementById('kitchenFind').addEventListener('click',()=>{const fd=new FormData();fd.append('action','ingredient_search');fd.append('ingredients',kitchen.join(','));ajax(fd).then(d=>{document.getElementById('kitchenResults').innerHTML=d.success?d.recipes.map(r=>`<a class="mini-recipe" target="_blank" href="recipe_detail.php?id=${r.id}"><img src="${r.image}"><span>${r.title}</span></a>`).join(''):'<p class="muted">'+d.message+'</p>';});});
</script>
</body>
</html>
