<?php
// === FILE: public/ve.php ===
// Trang giới thiệu AEFOOD (About Page)
require_once __DIR__ . '/../includes/db.php';
$pageTitle = 'AEFOOD — Hành trình ngon lành như ở nhà';
$bodyClass = 'about-page';
$additionalStyles = [
    'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;500;600&display=swap',
    'assets/css/about.css'
];
require_once __DIR__ . '/../includes/header.php';
?>

<main class="about-main">
  <!-- Banner giới thiệu -->
  <section class="about-hero text-white d-flex align-items-center">
    <div class="container position-relative">
      <div class="row align-items-center">
        <div class="col-lg-7">
          <span class="badge rounded-pill text-dark bg-warning fw-semibold mb-3 px-4 py-2 shadow-sm">AEFOOD — Vị ngon được yêu thích toàn cầu</span>
          <h1 class="display-4 fw-bold mb-3">AEFOOD — Hành trình ngon lành như ở nhà</h1>
          <p class="lead text-white-75 mb-4">Từ những sợi mì vàng óng, rau củ tươi giòn cho tới gia vị bí truyền, AEFOOD kết hợp sự tinh tế và cảm hứng ẩm thực đường phố để mang đến trải nghiệm như dùng bữa tại chính căn bếp của bạn.</p>
          <div class="d-flex flex-wrap gap-3">
            <a class="btn btn-warning btn-lg text-dark fw-semibold px-4" href="menu.php">Khám phá thực đơn</a>
          </div>
        </div>
      </div>
    </div>
    <div class="hero-overlay"></div>
  </section>

  <!-- Phần nội dung giới thiệu -->
  <section class="about-intro py-5">
    <div class="container py-4">
      <div class="row align-items-center g-5">
        <div class="col-lg-6">
          <div class="intro-gallery">
            <!-- IMAGE: Thay các src dưới đây bằng ảnh món ăn thật của bạn -->
            <img class="intro-photo primary" src="https://images3.alphacoders.com/922/thumb-1920-922680.jpg" alt="Món ăn ấm  (thay đường dẫn ảnh)">
            <img class="intro-photo secondary" src="https://trixie.com.vn/media/images/product/21570638/15-my-y-sot-bo-bam.jpg" alt="Bàn tiệc  (thay đường dẫn)">
            <div class="chef-badge shadow-lg">
              <span class="badge-icon"><i class="bi bi-people-fill"></i></span>
              <div>
                <p class="small mb-0 text-uppercase fw-semibold text-dark">Hơn 64 bậc thầy ẩm thực AEFOOD</p>
                <span class="fw-bold">Cùng sáng tạo mỗi ngày</span>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-6">
          <span class="section-eyebrow text-warning fw-semibold text-uppercase">Bắt đầu từ những khát khao…</span>
          <h2 class="display-6 fw-bold mb-4">Nuôi dưỡng niềm đam mê ẩm thực với những hương vị khiến bạn nhớ mãi.</h2>
          <p class="text-secondary mb-4">AEFOOD chuyển hoá những bữa ăn thường ngày thành trải nghiệm trọn vẹn. Chúng tôi kết hợp nguyên liệu tinh tuyển, quy trình chuẩn và trái tim của người đầu bếp để tạo nên những món ăn khẩu vị Việt - phong cách quốc tế.</p>

          <div class="intro-items">
            <div class="intro-item">
              <h5 class="fw-semibold mb-2"><i class="bi bi-heart-fill text-warning me-2"></i>Câu chuyện của chúng tôi</h5>
              <p class="text-secondary mb-0">Khởi nguồn từ căn bếp nhỏ, AEFOOD mong muốn mỗi bữa ăn đều là lời nhắn gửi yêu thương đến gia đình và bạn bè.</p>
            </div>
            <div class="intro-item">
              <h5 class="fw-semibold mb-2"><i class="bi bi-globe text-warning me-2"></i>Sứ mệnh của chúng tôi</h5>
              <p class="text-secondary mb-0">Mang ẩm thực nhanh lên tầm cao mới với nguyên liệu sạch, dịch vụ tận tâm và sự sáng tạo bất tận.</p>
            </div>
            <div class="intro-item">
              <h5 class="fw-semibold mb-2"><i class="bi bi-stars text-warning me-2"></i>Tầm nhìn của chúng tôi</h5>
              <p class="text-secondary mb-0">Trở thành điểm đến số 1 cho những ai yêu ẩm thực, mong mỏi trải nghiệm vị ngon chuẩn AEFOOD ở bất cứ đâu.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Lý do chọn AEFOOD -->
  <section class="about-reasons py-5 text-white">
    <div class="container py-4">
      <div class="row justify-content-between align-items-center g-5">
        <div class="col-lg-5">
          <span class="section-eyebrow text-warning text-uppercase fw-semibold">Vì sao chọn AEFOOD</span>
          <h2 class="display-6 fw-bold mb-3">Những lý do đáng để chọn AEFOOD</h2>
          <p class="text-white-75 mb-4">Khi chúng tôi kết hợp nguồn nguyên liệu tươi mới, quy trình chuẩn hoá và đội ngũ đầu bếp đầy đam mê, mỗi món ăn bạn thưởng thức đều là lời cam kết về chất lượng.</p>
         
        </div>
        <div class="col-lg-7">
          <div class="row g-4">
            <div class="col-md-4">
              <div class="reason-card h-100">
                <div class="reason-icon mb-3"><i class="bi bi-egg-fried"></i></div>
                <h5 class="fw-semibold mb-2">Sự tươi mát</h5>
                <p class="text-white-75 mb-0">Nguyên liệu thu mua trực tiếp mỗi sáng, bảo quản lạnh chuẩn Châu Âu để giữ trọn dưỡng chất.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="reason-card h-100">
                <div class="reason-icon mb-3"><i class="bi bi-emoji-smile"></i></div>
                <h5 class="fw-semibold mb-2">Hương vị bạn sẽ nhớ</h5>
                <p class="text-white-75 mb-0">Gia vị phối trộn độc quyền, cân bằng vị ngon giúp mỗi bữa ăn của bạn luôn tròn đầy cảm xúc.</p>
              </div>
            </div>
            <div class="col-md-4">
              <div class="reason-card h-100">
                <div class="reason-icon mb-3"><i class="bi bi-award-fill"></i></div>
                <h5 class="fw-semibold mb-2">Sự hoàn hảo do đầu bếp chế tác</h5>
                <p class="text-white-75 mb-0">Đầu bếp AEFOOD liên tục nghiên cứu, học hỏi tinh hoa ẩm thực quốc tế để làm phong phú thực đơn.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Video & thống kê -->
  <section class="about-video py-5">
    <div class="container py-4">
      <div class="row g-5 align-items-center">
        <div class="col-lg-6">
          <div class="video-card position-relative overflow-hidden rounded-4 shadow-lg">
            <!-- IMAGE: Thay bằng ảnh món ăn video -->
            <img src="https://t3.ftcdn.net/jpg/05/68/97/40/360_F_568974058_H9Nbxr9Nt2VGvjQruE9VF9RTasWGhSvg.jpg" alt="Video món ăn aefood (thay ảnh)" class="img-fluid w-100">
           
              <span class="play-icon"><i class="bi bi-play-fill"></i></span>
             
            </button>
          </div>
        </div>
        <div class="col-lg-6">
          <span class="section-eyebrow text-warning text-uppercase fw-semibold">Những con số biết nói</span>
          <h2 class="display-6 fw-bold mb-4">Đằng sau mỗi miếng cắn là cả một đội ngũ tận tâm.</h2>
          <div class="row g-4">
            <div class="col-sm-6">
              <div class="stat-card shadow-sm">
                <div class="stat-value">242+</div>
                <p class="stat-label mb-0">Menu độc đáo</p>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="stat-card shadow-sm">
                <div class="stat-value">1.982+</div>
                <p class="stat-label mb-0">Đánh giá tích cực</p>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="stat-card shadow-sm">
                <div class="stat-value">174+</div>
                <p class="stat-label mb-0">Cửa hàng toàn quốc</p>
              </div>
            </div>
            <div class="col-sm-6">
              <div class="stat-card shadow-sm">
                <div class="stat-value">9.971+</div>
                <p class="stat-label mb-0">Đơn hàng đã phục vụ</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</main>

<!-- Modal video -->
<div class="modal fade" id="aboutVideoModal" tabindex="-1" aria-labelledby="aboutVideoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content bg-black text-white">
      <div class="modal-header border-secondary">
        <h5 class="modal-title" id="aboutVideoModalLabel">Hành trình AEFOOD</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng"></button>
      </div>
      <div class="modal-body p-0 ratio ratio-16x9">
        <iframe src="" title="AEFOOD video" allow="autoplay; encrypted-media" allowfullscreen></iframe>
      </div>
    </div>
  </div>
</div>

<?php
$additionalScripts = ['assets/js/about.js'];
require_once __DIR__ . '/../includes/footer.php';
?>
