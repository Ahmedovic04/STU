<?php
require_once '../includes/config.php';
requireAdmin();
$user = currentUser();
$pageTitle = 'لوحة المدير - ' . SITE_NAME;

$db = getDB();
$today = date('Y-m-d');
$totalClasses  = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
$totalStudents = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
$totalUsers    = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$calledToday   = $db->prepare("SELECT COUNT(*) FROM dismissal_calls WHERE call_date=?");
$calledToday->execute([$today]);
$calledToday   = $calledToday->fetchColumn();

include '../includes/header.php';
?>

<!-- Sidebar overlay -->
<div class="sidebar-overlay" onclick="toggleSidebar()"></div>

<!-- SIDEBAR -->
<aside class="sidebar">
  <div class="sidebar-logo">
    <button class="sidebar-close" onclick="toggleSidebar()">✕</button>
    <div class="logo-icon">🏫</div>
    <div>
      <div class="logo-text"><?= htmlspecialchars(SITE_NAME) ?></div>
      <div class="logo-sub">لوحة المدير</div>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-label">الإدارة</div>
    <a class="nav-item active" onclick="showSection('dashboard')"><span class="nav-icon">📊</span> الرئيسية</a>
    <a class="nav-item" onclick="showSection('classes')"><span class="nav-icon">🏛️</span> الصفوف</a>
    <a class="nav-item" onclick="showSection('students')"><span class="nav-icon">👨‍🎓</span> الطلاب</a>
    <a class="nav-item" onclick="showSection('users')"><span class="nav-icon">👥</span> المستخدمون</a>
    <a class="nav-item" onclick="showSection('card-settings')"><span class="nav-icon">📇</span> إعدادات البطاقة</a>
    <div class="nav-section-label" style="margin-top:16px">التقارير</div>
    <a class="nav-item" onclick="showSection('log')"><span class="nav-icon">📋</span> سجل اليوم</a>
    <a class="nav-item" onclick="showSection('reports')"><span class="nav-icon">📄</span> تقارير مخصصة</a>
  </nav>

  <div class="sidebar-footer">
    <div class="user-card">
      <div class="user-avatar">👤</div>
      <div class="user-info">
        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
        <div class="user-role">مدير النظام</div>
      </div>
    </div>
    <a href="#" class="btn-logout" style="margin-bottom:8px" onclick="openChangePassword();return false;">🔑 تغيير كلمة المرور</a>
    <a href="../api/auth.php?action=logout" class="btn-logout">🚪 تسجيل الخروج</a>
  </div>
</aside>

<!-- MAIN -->
<div class="main-wrapper">
  <div class="topbar">
    <div style="display:flex;align-items:center;gap:12px">
      <button class="hamburger" onclick="toggleSidebar()">☰</button>
      <div class="topbar-title" id="sectionTitle">لوحة التحكم</div>
    </div>
    <div class="topbar-right">
      <div class="topbar-date" id="todayDate"></div>
    </div>
  </div>

  <div class="page-content">

    <!-- ===== DASHBOARD ===== -->
    <div id="section-dashboard">
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon" style="background:#eef2ff">🏛️</div>
          <div class="stat-info">
            <div class="stat-number"><?= $totalClasses ?></div>
            <div class="stat-label">إجمالي الصفوف</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#ecfdf5">👨‍🎓</div>
          <div class="stat-info">
            <div class="stat-number"><?= $totalStudents ?></div>
            <div class="stat-label">إجمالي الطلاب</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fff3e0">🔔</div>
          <div class="stat-info">
            <div class="stat-number"><?= $calledToday ?></div>
            <div class="stat-label">مستدعون اليوم</div>
          </div>
        </div>
        <div class="stat-card">
          <div class="stat-icon" style="background:#fce4ec">👥</div>
          <div class="stat-info">
            <div class="stat-number"><?= $totalUsers ?></div>
            <div class="stat-label">المستخدمون</div>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h2>📋 آخر استدعاءات اليوم</h2></div>
        <div class="card-body" id="dashLogBody">
          <div style="text-align:center;padding:40px;color:var(--text-muted)">جاري التحميل...</div>
        </div>
      </div>
    </div>

    <!-- ===== CLASSES ===== -->
    <div id="section-classes" style="display:none">
      <div class="card">
        <div class="card-header">
          <h2>🏛️ إدارة الصفوف</h2>
          <button class="btn btn-accent" onclick="openModal('modalAddClass')">+ إضافة صف</button>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <div style="margin-bottom:10px;display:flex;gap:10px">
              <button class="btn btn-danger btn-sm" id="btnBulkDeleteClasses" onclick="bulkDeleteClasses()" style="display:none">🗑️ حذف المحدد</button>
            </div>
            <table>
              <thead>
                <tr>
                  <th><input type="checkbox" id="selectAllClasses" onclick="toggleSelectAll('classes')"></th>
                  <th>#</th>
                  <th>اسم الصف</th>
                  <th>المرحلة</th>
                  <th>عدد الطلاب</th>
                  <th>الإجراءات</th>
                </tr>
              </thead>
              <tbody id="classesTable"><tr><td colspan="6" style="text-align:center;padding:40px;color:var(--text-muted)">جاري التحميل...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== STUDENTS ===== -->
    <div id="section-students" style="display:none">
      <div class="card">
        <div class="card-header">
          <h2>👨‍🎓 إدارة الطلاب</h2>
          <div style="display:flex;gap:8px;flex-wrap:wrap">
            <button class="btn btn-ghost" onclick="openBulkImport()">📋 استيراد قائمة</button>
            <button class="btn btn-ghost" id="btnDownloadClassCards" onclick="downloadClassCards()" style="display:none">🖨️ طباعة بطاقات الصف</button>
            <button class="btn btn-ghost" onclick="downloadAllCards()">📄 تحميل جميع البطاقات PDF</button>
            <button class="btn btn-primary" onclick="openRfidManagerModal()">📡 ربط بطاقات RFID</button>
            <button class="btn btn-accent" onclick="openModal('modalAddStudent')">+ إضافة طالب</button>
          </div>
        </div>
        <div class="card-body">
          <div style="display:flex;gap:12px;margin-bottom:20px;flex-wrap:wrap">
            <div class="form-group" style="max-width:280px;margin-bottom:0;flex:1">
              <input type="text" class="form-control" id="searchStudent" placeholder="🔍 بحث بالاسم، الرقم، أو الصف..." oninput="loadStudentsAdmin()">
            </div>
            <div class="form-group" style="max-width:200px;margin-bottom:0;flex:1">
              <select class="form-control" id="filterClass" onchange="onFilterClassChange()">
                <option value="">— جميع الصفوف —</option>
              </select>
            </div>
          </div>
            <div style="margin-bottom:10px;display:flex;gap:10px;justify-content:space-between;align-items:center">
              <button class="btn btn-danger btn-sm" id="btnBulkDeleteStudents" onclick="bulkDeleteStudents()" style="display:none">🗑️ حذف المحدد</button>
              <div id="paginationInfo" style="font-size:13px;color:var(--text-muted)"></div>
            </div>
            <table>
              <thead>
                <tr>
                  <th><input type="checkbox" id="selectAllStudents" onclick="toggleSelectAll('students')"></th>
                  <th>#</th>
                  <th>اسم الطالب</th>
                  <th>الرقم</th>
                  <th>الصف</th>
                  <th>بطاقة RFID</th>
                  <th>الإجراءات</th>
                </tr>
              </thead>
              <tbody id="studentsTable"><tr><td colspan="7" style="text-align:center;padding:40px;color:var(--text-muted)">جاري التحميل...</td></tr></tbody>
            </table>
          <div style="margin-top:20px;display:flex;justify-content:center;gap:10px">
            <button class="btn btn-ghost" id="btnPrevPage" onclick="prevPage()">السابق</button>
            <button class="btn btn-ghost" id="btnNextPage" onclick="nextPage()">التالي</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== USERS ===== -->
    <div id="section-users" style="display:none">
      <div class="card">
        <div class="card-header">
          <h2>👥 إدارة المستخدمين</h2>
          <button class="btn btn-accent" onclick="openModal('modalAddUser')">+ إضافة مستخدم</button>
        </div>
        <div class="card-body">
          <div class="table-wrap">
            <table>
              <thead><tr><th>#</th><th>الاسم</th><th>اسم المستخدم</th><th>الدور</th><th>الإجراءات</th></tr></thead>
              <tbody id="usersTable"><tr><td colspan="5" style="text-align:center;padding:40px;color:var(--text-muted)">جاري التحميل...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== LOG ===== -->
    <div id="section-log" style="display:none">
      <div class="card">
        <div class="card-header" style="display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-bottom:15px">
          <h2>📋 سجل استدعاءات اليوم</h2>
          <button class="btn btn-ghost btn-sm" onclick="loadLog()">🔄 تحديث</button>
          <button class="btn btn-danger btn-sm" onclick="resetCalls()" style="display:flex;align-items:center;gap:6px">🧹 تصفير الاستدعاءات</button>
        </div>
        <div class="card-body" id="logBody">جاري التحميل...</div>
      </div>
    </div>

    <!-- ===== CARD SETTINGS ===== -->
    <div id="section-card-settings" style="display:none">
      <div class="card">
        <div class="card-header">
          <h2>📇 إعدادات طباعة البطاقة الذكية</h2>
          <button class="btn btn-accent" onclick="saveCardSettings()">💾 حفظ الإعدادات</button>
        </div>
        <div class="card-body">

          <!-- Section: Card Size & Font -->
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:20px">
            <h3 style="margin:0 0 16px;font-size:14px;color:var(--primary);display:flex;align-items:center;gap:8px">📐 أبعاد البطاقة والخط</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px">
              <div class="form-group" style="margin:0">
                <label class="form-label">حجم الخط الأساسي (pt)</label>
                <input type="number" class="form-control" id="set-font-size" value="11" min="7" max="16">
                <small style="color:var(--text-muted)">القيمة الافتراضية: 11</small>
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">عرض البطاقة (بوصة)</label>
                <input type="number" step="0.01" class="form-control" id="set-card-width" value="3.37">
                <small style="color:var(--text-muted)">القياسي CR80: 3.37</small>
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">ارتفاع البطاقة (بوصة)</label>
                <input type="number" step="0.01" class="form-control" id="set-card-height" value="2.125">
                <small style="color:var(--text-muted)">القياسي CR80: 2.125</small>
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">حجم صورة QR (px)</label>
                <input type="number" class="form-control" id="set-barcode-size" value="80" min="50" max="150">
                <small style="color:var(--text-muted)">الافتراضي: 80</small>
              </div>
            </div>
          </div>

          <!-- Section: Colors -->
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:20px">
            <h3 style="margin:0 0 16px;font-size:14px;color:var(--primary);display:flex;align-items:center;gap:8px">🎨 ألوان البطاقة</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(200px, 1fr));gap:16px">
              <div class="form-group" style="margin:0">
                <label class="form-label">لون الترويسة والتذييل</label>
                <div style="display:flex;align-items:center;gap:10px">
                  <input type="color" id="set-header-color" value="#4f46e5" style="width:48px;height:40px;border:none;border-radius:8px;cursor:pointer;padding:2px">
                  <input type="text" id="set-header-color-text" class="form-control" value="#4f46e5" placeholder="#4f46e5" style="font-family:monospace" oninput="syncColorFromText('header')">
                </div>
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">لون نص بيانات الطالب</label>
                <div style="display:flex;align-items:center;gap:10px">
                  <input type="color" id="set-text-color" value="#1e293b" style="width:48px;height:40px;border:none;border-radius:8px;cursor:pointer;padding:2px">
                  <input type="text" id="set-text-color-text" class="form-control" value="#1e293b" placeholder="#1e293b" style="font-family:monospace" oninput="syncColorFromText('text')">
                </div>
              </div>
            </div>
          </div>

          <!-- Section: School Info -->
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:20px">
            <h3 style="margin:0 0 16px;font-size:14px;color:var(--primary);display:flex;align-items:center;gap:8px">🏫 بيانات المدرسة على البطاقة</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
              <div class="form-group" style="margin:0">
                <label class="form-label">اسم المدرسة على البطاقة</label>
                <input type="text" class="form-control" id="set-school-name" placeholder="اتركه فارغاً لاستخدام اسم المدرسة الافتراضي">
              </div>
              <div class="form-group" style="margin:0">
                <label class="form-label">العنوان الفرعي (اختياري)</label>
                <input type="text" class="form-control" id="set-school-subtitle" placeholder="مثال: نظام الاستدعاء الذكي">
              </div>
            </div>
          </div>

          <!-- Section: Toggle Fields -->
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:28px">
            <h3 style="margin:0 0 16px;font-size:14px;color:var(--primary);display:flex;align-items:center;gap:8px">🔀 عناصر تظهر على البطاقة المطبوعة</h3>
            <div style="display:flex;flex-direction:column;gap:14px">
              <label style="display:flex;align-items:center;gap:12px;cursor:pointer;padding:12px 16px;background:white;border:1px solid var(--border);border-radius:10px">
                <input type="checkbox" id="set-show-rfid" checked style="width:18px;height:18px;accent-color:var(--primary);cursor:pointer">
                <div>
                  <div style="font-weight:700;color:var(--text)">🏷️ إظهار رقم RFID UID على البطاقة</div>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:2px">يُطبع رقم البطاقة الذكية (UID) بالأسفل ليتمكن ولي الأمر من مسحها بسهولة</div>
                </div>
              </label>
              <label style="display:flex;align-items:center;gap:12px;cursor:pointer;padding:12px 16px;background:white;border:1px solid var(--border);border-radius:10px">
                <input type="checkbox" id="set-show-student-number" checked style="width:18px;height:18px;accent-color:var(--primary);cursor:pointer">
                <div>
                  <div style="font-weight:700;color:var(--text)">🔢 إظهار الرقم الطلابي على البطاقة</div>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:2px">يُطبع الرقم الطلابي الخاص بالطالب على البطاقة</div>
                </div>
              </label>
              <label style="display:flex;align-items:center;gap:12px;cursor:pointer;padding:12px 16px;background:white;border:1px solid var(--border);border-radius:10px">
                <input type="checkbox" id="set-show-qr" checked style="width:18px;height:18px;accent-color:var(--primary);cursor:pointer">
                <div>
                  <div style="font-weight:700;color:var(--text)">📱 إظهار رمز QR Code على البطاقة</div>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:2px">يُطبع رمز QR لمسحه مباشرة بدلاً من بطاقة RFID</div>
                </div>
              </label>
            </div>
          </div>

          <!-- Section: Print Mode & Card Printers -->
          <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:20px;margin-bottom:28px">
            <h3 style="margin:0 0 16px;font-size:14px;color:var(--primary);display:flex;align-items:center;gap:8px">🖨️ نمط الطباعة الافتراضي (طابعات البطاقات / ورق A4)</h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(260px, 1fr));gap:16px;margin-bottom:16px">
              <label style="display:flex;align-items:flex-start;gap:12px;cursor:pointer;padding:14px;background:white;border:2px solid var(--border);border-radius:10px">
                <input type="radio" name="print_mode_radio" id="set-print-mode-card" value="card" checked style="margin-top:4px" onchange="updatePreview()">
                <div>
                  <div style="font-weight:700;color:var(--text)">💳 طابعة كروت مخصصة (Zebra / Evolis / Fargo)</div>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:3px">مقاس بطاقة مفردة CR-80 (3.37" × 2.125") بدون هوامش، جاهزة للطباعة مباشرة على البطاقات البلاستيكية الذكية RFID.</div>
                </div>
              </label>
              <label style="display:flex;align-items:flex-start;gap:12px;cursor:pointer;padding:14px;background:white;border:2px solid var(--border);border-radius:10px">
                <input type="radio" name="print_mode_radio" id="set-print-mode-sheet" value="sheet" style="margin-top:4px" onchange="updatePreview()">
                <div>
                  <div style="font-weight:700;color:var(--text)">📄 طابعة ورق عادية (ورق A4)</div>
                  <div style="font-size:12px;color:var(--text-muted);margin-top:3px">تجميع 6 بطاقات في صفحة A4 واحدة مناسبة للطباعة على ورق مقوى أو التغليف الحراري والقص.</div>
                </div>
              </label>
            </div>

            <div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:14px 16px;font-size:13px;color:#1e40af;line-height:1.6">
              <strong>💡 إرشادات مهمة للطباعة المباشرة على طابعة البطاقات (Zebra / Evolis / Magicard):</strong>
              <ul style="margin:6px 0 0;padding-right:20px;list-style-type:disc">
                <li>في نافذة الطباعة الخاصة بالمتصفح، اختر طابعة البطاقات (مثال: <b>Zebra ZC100 / ZXP Series</b> أو <b>Evolis</b>).</li>
                <li>اضبط <b>الهوامش (Margins)</b> على: <b>بلا / None (0)</b> لتفادي أي إزاحة في طباعة البطاقة.</li>
                <li>تأكد من تفعيل خيار <b>رسومات الخلفية (Background graphics)</b> لطباعة ألوان الترويسة والتصميم بكامل الجودة.</li>
                <li>اختر مقاس الورق في إعدادات الطابعة: <b>CR-80</b> أو <b>Card</b> أو <b>Custom: 85.6 × 54 mm</b>.</li>
              </ul>
            </div>
          </div>

          <!-- Live Preview -->
          <div class="preview-area" style="padding:24px;background:linear-gradient(135deg,#f4f6ff,#eef2ff);border-radius:16px;text-align:center;border:1px solid var(--border)">
            <h3 style="margin-bottom:20px;color:var(--primary);font-size:15px">👀 معاينة مباشرة للبطاقة</h3>
            <div id="card-preview-container" style="display:flex;justify-content:center"></div>
            <button class="btn btn-ghost btn-sm" style="margin-top:20px" onclick="updatePreview()">🔄 تحديث المعاينة</button>
          </div>

        </div>
      </div>
    </div>

    <!-- ===== REPORTS ===== -->
    <div id="section-reports" style="display:none">
      <div class="card">
        <div class="card-header">
          <h2>📄 تقارير الاستدعاءات</h2>
        </div>
        <div class="card-body">
          <div style="display:flex;gap:15px;align-items:flex-end;margin-bottom:25px;flex-wrap:wrap;background:#f8fafc;padding:20px;border-radius:12px;border:1px solid var(--border)">
            <div class="form-group" style="margin:0;flex:1;min-width:150px">
              <label class="form-label">من تاريخ</label>
              <input type="date" class="form-control" id="reportFrom" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="form-group" style="margin:0;flex:1;min-width:150px">
              <label class="form-label">إلى تاريخ</label>
              <input type="date" class="form-control" id="reportTo" value="<?= date('Y-m-d') ?>">
            </div>
            <button class="btn btn-primary" style="height:46px" onclick="generateReport()">🔍 عرض التقرير</button>
            <button class="btn btn-ghost" id="btnExportPDF" style="height:46px;display:none" onclick="exportReportPDF()">🖨️ تحميل PDF</button>
          </div>

          <div id="reportResultArea">
            <div style="text-align:center;padding:40px;color:var(--text-muted)">اختر التاريخ واضغط على "عرض التقرير"</div>
          </div>
        </div>
      </div>
    </div>

  </div><!-- /page-content -->
</div><!-- /main-wrapper -->

<!-- ===== MODALS ===== -->

<!-- Add Class Modal -->
<div class="modal-overlay" id="modalAddClass">
  <div class="modal">
    <div class="modal-header"><h3>➕ إضافة صف دراسي</h3><button class="modal-close" onclick="closeModal('modalAddClass')">✕</button></div>
    <div class="modal-body">
      <p style="font-size:13px;color:var(--text-muted);margin-bottom:18px;line-height:1.7;background:var(--bg);padding:12px;border-radius:8px">
        💡 اكتب اسم الصف كما تريد تماماً — مثل: <strong>1/أ</strong> أو <strong>الأول الابتدائي أ</strong> أو <strong>Grade 3A</strong>
      </p>
      <div class="form-group">
        <label class="form-label">اسم الصف *</label>
        <input class="form-control" id="className" placeholder="اكتب اسم الصف بأي صيغة تريد..." style="font-size:17px;font-weight:700">
      </div>
      <div class="form-group">
        <label class="form-label">المرحلة / التصنيف <span style="color:var(--text-muted);font-weight:400">(اختياري - للتجميع)</span></label>
        <input class="form-control" id="classGrade" placeholder="مثال: الابتدائية، المتوسطة، الثانوية...">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalAddClass')">إلغاء</button>
      <button class="btn btn-accent" onclick="addClass()">✅ إضافة الصف</button>
    </div>
  </div>
</div>

<!-- Rename Class Modal -->
<div class="modal-overlay" id="modalRenameClass">
  <div class="modal">
    <div class="modal-header"><h3>✏️ تعديل اسم الصف</h3><button class="modal-close" onclick="closeModal('modalRenameClass')">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="renameClassId">
      <div class="form-group">
        <label class="form-label">الاسم الجديد للصف *</label>
        <input class="form-control" id="renameClassName" placeholder="اكتب الاسم الجديد..." style="font-size:17px;font-weight:700">
      </div>
      <div class="form-group">
        <label class="form-label">المرحلة / التصنيف <span style="color:var(--text-muted);font-weight:400">(اختياري)</span></label>
        <input class="form-control" id="renameClassGrade" placeholder="مثال: الابتدائية...">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalRenameClass')">إلغاء</button>
      <button class="btn btn-accent" onclick="renameClass()">✅ حفظ التعديل</button>
    </div>
  </div>
</div>

<!-- Bulk Import Students Modal -->
<div class="modal-overlay" id="modalBulkImport">
  <div class="modal" style="max-width:560px">
    <div class="modal-header"><h3>📋 استيراد أسماء الطلاب</h3><button class="modal-close" onclick="closeModal('modalBulkImport')">✕</button></div>
    <div class="modal-body">
      <div class="form-group">
        <label class="form-label">اختر الصف *</label>
        <select class="form-control" id="bulkClassId"></select>
      </div>
      <div class="form-group">
        <label class="form-label">الصق الأسماء هنا *</label>
        <div style="font-size:12px;color:var(--text-muted);margin-bottom:8px;line-height:1.8">
          📌 كل اسم في سطر منفصل — يمكن نسخها من Excel أو Word أو أي مصدر<br>
          ✅ يتجاهل الترقيم التلقائي (١- أو 1. أو 1) تلقائياً
        </div>
        <textarea class="form-control" id="bulkNames" rows="12"
          placeholder="أحمد محمد العتيبي&#10;عبدالله سالم الزهراني&#10;فيصل عمر الشمري&#10;خالد ناصر الدوسري&#10;..."
          style="font-size:15px;line-height:2;resize:vertical"></textarea>
        <div id="bulkPreviewCount" style="margin-top:8px;font-size:13px;color:var(--text-muted)"></div>
      </div>
    </div>
    <div class="modal-footer" style="justify-content:space-between;flex-wrap:wrap;gap:10px">
      <div id="bulkResult" style="font-size:13px;color:var(--success)"></div>
      <div style="display:flex;gap:10px">
        <button class="btn btn-ghost" onclick="closeModal('modalBulkImport')">إغلاق</button>
        <button class="btn btn-accent" onclick="bulkImport()" id="bulkImportBtn">📥 استيراد الأسماء</button>
      </div>
    </div>
  </div>
</div>

<!-- Add Student Modal -->
<div class="modal-overlay" id="modalAddStudent">
  <div class="modal">
    <div class="modal-header"><h3>إضافة طالب</h3><button class="modal-close" onclick="closeModal('modalAddStudent')">✕</button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الاسم الكامل *</label><input class="form-control" id="studentName" placeholder="اسم الطالب"></div>
      <div class="form-group"><label class="form-label">الصف *</label><select class="form-control" id="studentClass"></select></div>
      <div class="form-group"><label class="form-label">الرقم الطلابي</label><input class="form-control" id="studentNum" placeholder="اختياري"></div>
      <div class="form-group">
        <label class="form-label">بطاقة RFID الذكية (UID) <span style="color:var(--text-muted);font-weight:400">(اختياري - لولي الأمر)</span></label>
        <input class="form-control" id="studentRfid" placeholder="مثال: 8A2B3C4D أو امسح البطاقة هنا" style="font-family:monospace;letter-spacing:1px;text-transform:uppercase">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalAddStudent')">إلغاء</button>
      <button class="btn btn-accent" onclick="addStudent()">حفظ</button>
    </div>
  </div>
</div>

<!-- Edit Student Modal -->
<div class="modal-overlay" id="modalEditStudent">
  <div class="modal">
    <div class="modal-header"><h3>تعديل بيانات الطالب</h3><button class="modal-close" onclick="closeModal('modalEditStudent')">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="editStudentId">
      <div class="form-group"><label class="form-label">الاسم الكامل *</label><input class="form-control" id="editStudentName"></div>
      <div class="form-group"><label class="form-label">الصف *</label><select class="form-control" id="editStudentClass"></select></div>
      <div class="form-group"><label class="form-label">الرقم الطلابي</label><input class="form-control" id="editStudentNum"></div>
      <div class="form-group">
        <label class="form-label">بطاقة RFID الذكية (UID) <span style="color:var(--text-muted);font-weight:400">(اختياري - لولي الأمر)</span></label>
        <input class="form-control" id="editStudentRfid" placeholder="مثال: 8A2B3C4D أو امسح البطاقة هنا" style="font-family:monospace;letter-spacing:1px;text-transform:uppercase">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalEditStudent')">إلغاء</button>
      <button class="btn btn-accent" onclick="updateStudent()">حفظ التعديل</button>
    </div>
  </div>
</div>

<!-- Quick RFID Assignment Modal -->
<div class="modal-overlay" id="modalRfidManager">
  <div class="modal" style="max-width:550px">
    <div class="modal-header">
      <h3>📡 إدارة وربط بطاقات RFID للطلاب</h3>
      <button class="modal-close" onclick="closeModal('modalRfidManager')">✕</button>
    </div>
    <div class="modal-body">
      <div style="background:#f8fafc;padding:14px;border-radius:10px;border:1px solid var(--border);margin-bottom:18px;font-size:13px;line-height:1.7;color:var(--text-muted)">
        💡 <strong>طريقة العمل:</strong> اختر الطالب، ثم اتصل بقارئ RFID مرة واحدة ومرر البطاقة. سيظهر رقم UID تلقائياً في الحقل، ثم اضغط "حفظ وربط البطاقة".
      </div>
      <div class="form-group">
        <label class="form-label">قارئ RFID المتصل بالكمبيوتر</label>
        <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">
          <button class="btn btn-primary" type="button" id="btnConnectRfidReader" onclick="connectRfidReader()">🔌 اتصال بقارئ RFID</button>
          <button class="btn btn-ghost" type="button" id="btnDisconnectRfidReader" onclick="disconnectRfidReader()" style="display:none">⏏️ قطع الاتصال</button>
        </div>
        <div id="rfidSerialStatus" style="margin-top:7px;font-size:13px;color:var(--text-muted)">
          استخدم Chrome أو Edge على الكمبيوتر. أغلق Serial Monitor في Arduino IDE قبل الاتصال.
        </div>
      </div>
      <div class="form-group">
        <label class="form-label">اختر الطالب المراد ربط البطاقة به *</label>
        <select class="form-control" id="rfidStudentSelect" style="font-size:15px;font-weight:600">
          <option value="">— جاري تحميل الطلاب —</option>
        </select>
      </div>
      <div class="form-group">
        <label class="form-label">رقم بطاقة RFID (UID) *</label>
        <div style="display:flex;gap:8px">
          <input class="form-control" id="rfidCardInput" placeholder="مثال: 4A8B2C1D" style="font-family:monospace;letter-spacing:2px;font-size:16px;text-transform:uppercase;font-weight:700">
          <button class="btn btn-ghost" type="button" onclick="clearRfidField()" title="مسح الحقل">✕</button>
        </div>
        <div id="rfidCardStatus" style="margin-top:6px;font-size:13px"></div>
      </div>
    </div>
    <div class="modal-footer" style="justify-content:space-between">
      <button class="btn btn-danger btn-sm" onclick="unlinkStudentRfid()" id="btnUnlinkRfid" style="display:none">🗑️ إلغاء ربط البطاقة</button>
      <div style="display:flex;gap:8px;margin-right:auto">
        <button class="btn btn-ghost" onclick="closeModal('modalRfidManager')">إلغاء</button>
        <button class="btn btn-accent" onclick="saveStudentRfid()">✅ حفظ وربط البطاقة</button>
      </div>
    </div>
  </div>
</div>
<div class="modal-overlay" id="modalAddUser">
  <div class="modal">
    <div class="modal-header"><h3>إضافة مستخدم</h3><button class="modal-close" onclick="closeModal('modalAddUser')">✕</button></div>
    <div class="modal-body">
      <div class="form-group"><label class="form-label">الاسم الكامل *</label><input class="form-control" id="userFullName"></div>
      <div class="form-group"><label class="form-label">اسم المستخدم *</label><input class="form-control" id="userUsername" dir="ltr"></div>
      <div class="form-group"><label class="form-label">كلمة المرور *</label><input type="password" class="form-control" id="userPassword"></div>
      <div class="form-group"><label class="form-label">الدور *</label>
        <select class="form-control" id="userRole">
          <option value="management">إداري (يستطيع استدعاء الطلاب)</option>
          <option value="admin">مدير (صلاحيات كاملة)</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalAddUser')">إلغاء</button>
      <button class="btn btn-accent" onclick="addUser()">حفظ</button>
    </div>
  </div>
</div>


<div class="modal-overlay" id="modalEditUser">
  <div class="modal">
    <div class="modal-header"><h3>✏️ تعديل مستخدم</h3><button class="modal-close" onclick="closeModal('modalEditUser')">✕</button></div>
    <div class="modal-body">
      <input type="hidden" id="editUserId">
      <div class="form-group"><label class="form-label">الاسم الكامل *</label><input class="form-control" id="editUserFullName"></div>
      <div class="form-group"><label class="form-label">اسم المستخدم *</label><input class="form-control" id="editUserUsername" dir="ltr"></div>
      <div class="form-group"><label class="form-label">كلمة مرور جديدة (اختياري)</label><input type="password" class="form-control" id="editUserPassword" autocomplete="new-password" placeholder="اتركها فارغة للإبقاء على الحالية"></div>
      <div class="form-group"><label class="form-label">تأكيد كلمة المرور الجديدة</label><input type="password" class="form-control" id="editUserPasswordConfirm" autocomplete="new-password" placeholder="أعد كتابة كلمة المرور الجديدة"></div>
      <div class="form-group"><label class="form-label">الدور *</label>
        <select class="form-control" id="editUserRole">
          <option value="management">إداري (يستطيع استدعاء الطلاب)</option>
          <option value="admin">مدير (صلاحيات كاملة)</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal('modalEditUser')">إلغاء</button>
      <button class="btn btn-accent" onclick="saveEditUser()">حفظ التعديلات</button>
    </div>
  </div>
</div>

<div id="toast-container"></div>

<style>
    /* ID Card Styling - Standard CR80 Size: 3.37" x 2.125" */
    .id-card-wrapper {
        width: 3.37in;
        height: 2.125in;
        background: white;
        border-radius: 8px;
        position: relative;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        direction: rtl;
        font-family: 'Tajawal', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        border: 1px solid #e2e8f0;
        margin: 0 auto;
        color: #000;
        box-sizing: border-box;
        box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }
    .id-card-header {
        text-align: center;
        padding: 12px 5px 8px;
        color: #fff;
        font-weight: 900;
        background: #4f46e5;
        width: 100%;
    }
    .id-card-body {
        flex: 1;
        display: flex;
        padding: 10px 15px;
        align-items: center;
        gap: 15px;
    }
    .id-card-info {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        overflow: hidden;
    }
    .student-field {
        margin-bottom: 6px;
    }
    .student-label {
        font-size: 8pt;
        color: #64748b;
        display: block;
        margin-bottom: 2px;
    }
    .student-value {
        font-size: 11pt;
        font-weight: 800;
        color: #1e293b;
        display: block;
        white-space: nowrap;
    }
    .id-card-qr-box {
        width: 80px;
        height: 80px;
        background: white;
        padding: 4px;
        border: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border-radius: 4px;
    }
    .id-card-footer {
        background: #4f46e5;
        padding: 8px;
        text-align: center;
        font-size: 8pt;
        color: #fff;
        font-weight: 600;
    }
</style>

<!-- Hidden Container for PDF Generation -->
<div id="print-area" style="position: absolute; top: 0; left: 0; width: 210mm; z-index: -1000; opacity: 0; background: white; overflow: visible;"></div>

<script src="../assets/js/common.js"></script>
<script src="../assets/js/qrcode.min.js"></script>
<script src="../assets/js/html2pdf.bundle.min.js"></script>

<script>
let allClasses = [];
let allStudents = [];
let currentStudentPage = 1;
const pageSize = 20;
let cardSettings = {
    font_size: 11,
    card_width: 3.37,
    card_height: 2.125,
    barcode_size: 80,
    header_color: '#4f46e5',
    text_color: '#1e293b',
    show_rfid: 1,
    show_student_number: 1,
    show_qr: 1,
    school_name: '',
    school_subtitle: ''
};
const SITE_BASE = window.location.origin;
const SITE_NAME = '<?= SITE_NAME ?>';

document.getElementById('todayDate').textContent = arabicDate();

async function initPage() {
    await loadInitialData();
}

async function loadInitialData() {
    try {
        const settingsRes = await apiGet('get_card_settings');
        if (settingsRes.success) cardSettings = settingsRes.data;
        applySettingsToUI();

        const classesRes = await apiGet('get_classes');
        allClasses = classesRes.data || [];
        const studentsRes = await apiGet('get_all_students');
        allStudents = studentsRes.data || [];
        renderFilters();
        loadStudentsAdmin();
        loadDashboard();
    } catch (e) {
        console.error("Init Error:", e);
    }
}

function applySettingsToUI() {
    document.getElementById('set-font-size').value    = cardSettings.font_size;
    document.getElementById('set-card-width').value   = cardSettings.card_width;
    document.getElementById('set-card-height').value  = cardSettings.card_height;
    document.getElementById('set-barcode-size').value = cardSettings.barcode_size;
    const hc = cardSettings.header_color || '#4f46e5';
    const tc = cardSettings.text_color   || '#1e293b';
    document.getElementById('set-header-color').value      = hc;
    document.getElementById('set-header-color-text').value = hc;
    document.getElementById('set-text-color').value        = tc;
    document.getElementById('set-text-color-text').value   = tc;
    document.getElementById('set-show-rfid').checked           = !!parseInt(cardSettings.show_rfid ?? 1);
    document.getElementById('set-show-student-number').checked = !!parseInt(cardSettings.show_student_number ?? 1);
    document.getElementById('set-show-qr').checked             = !!parseInt(cardSettings.show_qr ?? 1);
    document.getElementById('set-school-name').value      = cardSettings.school_name || '';
    document.getElementById('set-school-subtitle').value  = cardSettings.school_subtitle || '';
    
    const pMode = cardSettings.print_mode || 'card';
    if (document.getElementById('set-print-mode-' + pMode)) {
        document.getElementById('set-print-mode-' + pMode).checked = true;
    }

    // Sync color picker -> text on change
    document.getElementById('set-header-color').oninput = function() {
        document.getElementById('set-header-color-text').value = this.value;
        updatePreview();
    };
    document.getElementById('set-text-color').oninput = function() {
        document.getElementById('set-text-color-text').value = this.value;
        updatePreview();
    };
}

async function saveCardSettings() {
    const fd = new FormData();
    fd.append('font_size',    document.getElementById('set-font-size').value);
    fd.append('card_width',   document.getElementById('set-card-width').value);
    fd.append('card_height',  document.getElementById('set-card-height').value);
    fd.append('barcode_size', document.getElementById('set-barcode-size').value);
    fd.append('header_color', document.getElementById('set-header-color').value);
    fd.append('text_color',   document.getElementById('set-text-color').value);
    if (document.getElementById('set-show-rfid').checked)           fd.append('show_rfid', '1');
    if (document.getElementById('set-show-student-number').checked) fd.append('show_student_number', '1');
    if (document.getElementById('set-show-qr').checked)             fd.append('show_qr', '1');
    fd.append('school_name',     document.getElementById('set-school-name').value.trim());
    fd.append('school_subtitle', document.getElementById('set-school-subtitle').value.trim());
    const selMode = document.querySelector('input[name="print_mode_radio"]:checked')?.value || 'card';
    fd.append('print_mode', selMode);
    
    const r = await api('update_card_settings', 'POST', fd);
    if (r.success) {
        toast(r.message);
        cardSettings = {
            font_size:           parseInt(document.getElementById('set-font-size').value),
            card_width:          parseFloat(document.getElementById('set-card-width').value),
            card_height:         parseFloat(document.getElementById('set-card-height').value),
            barcode_size:        parseInt(document.getElementById('set-barcode-size').value),
            header_color:        document.getElementById('set-header-color').value,
            text_color:          document.getElementById('set-text-color').value,
            show_rfid:           document.getElementById('set-show-rfid').checked ? 1 : 0,
            show_student_number: document.getElementById('set-show-student-number').checked ? 1 : 0,
            show_qr:             document.getElementById('set-show-qr').checked ? 1 : 0,
            school_name:         document.getElementById('set-school-name').value.trim(),
            school_subtitle:     document.getElementById('set-school-subtitle').value.trim(),
            print_mode:          selMode
        };
        updatePreview();
    } else {
        toast(r.message, 'error');
    }
}

function updatePreview() {
    const selMode = document.querySelector('input[name="print_mode_radio"]:checked')?.value || 'card';
    cardSettings = {
        font_size:           parseInt(document.getElementById('set-font-size').value)    || 11,
        card_width:          parseFloat(document.getElementById('set-card-width').value) || 3.37,
        card_height:         parseFloat(document.getElementById('set-card-height').value)|| 2.125,
        barcode_size:        parseInt(document.getElementById('set-barcode-size').value) || 80,
        header_color:        document.getElementById('set-header-color').value || '#4f46e5',
        text_color:          document.getElementById('set-text-color').value   || '#1e293b',
        show_rfid:           document.getElementById('set-show-rfid').checked           ? 1 : 0,
        show_student_number: document.getElementById('set-show-student-number').checked ? 1 : 0,
        show_qr:             document.getElementById('set-show-qr').checked             ? 1 : 0,
        school_name:         document.getElementById('set-school-name').value.trim(),
        school_subtitle:     document.getElementById('set-school-subtitle').value.trim(),
        print_mode:          selMode
    };

    const container = document.getElementById('card-preview-container');
    const dummyStudent = {
        id: 'preview',
        full_name: 'محمد أحمد العتيبي',
        class_name: '5 / أ',
        student_number: '47382910',
        barcode: 'test',
        rfid_uid: 'A3B4C5D6'
    };
    container.innerHTML = createCardHTML(dummyStudent);
    
    if (cardSettings.show_qr) {
        const qrBox = document.getElementById('qr-box-preview');
        if (qrBox) {
            new QRCode(qrBox, {
                text: SITE_BASE + '/call.php?code=test',
                width: cardSettings.barcode_size - 10,
                height: cardSettings.barcode_size - 10,
                correctLevel: 1
            });
        }
    }
}

function syncColorFromText(type) {
    const textEl  = document.getElementById('set-' + type + '-color-text');
    const colorEl = document.getElementById('set-' + type + '-color');
    const val = textEl.value.trim();
    if (/^#[0-9a-fA-F]{6}$/.test(val)) {
        colorEl.value = val;
        updatePreview();
    }
}

function renderFilters() {
    const filters = ['filterClass', 'studentClass', 'editStudentClass', 'bulkClassId'];
    const options = allClasses.map(c => '<option value="' + c.id + '">' + c.name + '</option>').join('');
    filters.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            const firstOpt = id === 'filterClass' ? '<option value="">— جميع الصفوف —</option>' : '<option value="">اختر الصف</option>';
            el.innerHTML = firstOpt + options;
        }
    });
}

function showSection(name) {
    document.querySelectorAll('[id^="section-"]').forEach(el => el.style.display = 'none');
    document.querySelectorAll('.nav-item').forEach(el => el.classList.remove('active'));
    document.getElementById('section-' + name).style.display = 'block';
    window.scrollTo({ top: 0 });
    document.getElementById('sectionTitle').textContent = sectionTitles[name] || 'لوحة التحكم';
    if (name === 'dashboard') loadDashboard();
    if (name === 'classes')   loadClasses();
    if (name === 'students')  loadInitialData();
    if (name === 'users')     loadUsers();
    if (name === 'log')       loadLog();
    if (name === 'card-settings') updatePreview();
    if (name === 'reports')   { /* logic handled by button */ }
}

const sectionTitles = {
    dashboard: 'لوحة التحكم',
    classes: 'إدارة الصفوف',
    students: 'إدارة الطلاب',
    users: 'إدارة المستخدمين',
    log: 'سجل الاستدعاءات',
    'card-settings': 'إعدادات البطاقة',
    reports: 'تقارير مخصصة'
};

async function loadClasses() {
    const r = await apiGet('get_classes');
    allClasses = r.data || [];
    const tbody = document.getElementById('classesTable');
    tbody.innerHTML = '';
    if (allClasses.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:40px">لا توجد صفوف</td></tr>';
        return;
    }
    allClasses.forEach((c, i) => {
        tbody.innerHTML += `<tr>
            <td><input type="checkbox" class="check-class" value="${c.id}" onclick="updateBulkBtn('classes')"></td>
            <td>${i+1}</td>
            <td style="font-weight:600">${c.name}</td>
            <td>${c.grade || '—'}</td>
            <td><span class="badge badge-admin">${c.student_count} طالب</span></td>
            <td style="display:flex;gap:6px">
                <button class="btn btn-ghost btn-sm" onclick="openRenameClass(${c.id}, '${c.name.replace(/'/g, "\\'")}', '${(c.grade||'').replace(/'/g, "\\'")}')">✏️</button>
                <button class="btn btn-danger btn-sm" onclick="deleteClass(${c.id}, '${c.name}')">🗑️</button>
            </td>
        </tr>`;
    });
    document.getElementById('selectAllClasses').checked = false;
    updateBulkBtn('classes');
}

async function addClass() {
    const name = document.getElementById('className').value.trim();
    const grade = document.getElementById('classGrade').value.trim();
    if (!name) { toast('اسم الصف مطلوب', 'error'); return; }
    const fd = new FormData(); fd.append('name', name); fd.append('grade', grade);
    const r = await api('add_class', 'POST', fd);
    if (r.success) { toast(r.message); closeModal('modalAddClass'); loadClasses(); } else toast(r.message, 'error');
}

async function deleteClass(id, name) {
    if (!confirm('هل أنت متأكد من حذف الصف ' + name + '؟')) return;
    const fd = new FormData(); fd.append('id', id);
    const r = await api('delete_class', 'POST', fd);
    if (r.success) { toast(r.message); loadClasses(); } else toast(r.message, 'error');
}

function loadStudentsAdmin() {
    const classId = document.getElementById('filterClass').value;
    const search  = document.getElementById('searchStudent').value.trim().toLowerCase();
    const tbody = document.getElementById('studentsTable');
    tbody.innerHTML = '';
    
    let filtered = allStudents;
    
    if (classId) filtered = filtered.filter(s => s.class_id == classId);
    if (search) {
        filtered = filtered.filter(s => 
            s.full_name.toLowerCase().includes(search) || 
            (s.student_number && s.student_number.toLowerCase().includes(search)) ||
            (s.class_name && s.class_name.toLowerCase().includes(search))
        );
    }

    // Pagination
    const total = filtered.length;
    const totalPages = Math.ceil(total / pageSize) || 1;
    if (currentStudentPage > totalPages) currentStudentPage = totalPages;
    if (currentStudentPage < 1) currentStudentPage = 1;

    const start = (currentStudentPage - 1) * pageSize;
    const end = start + pageSize;
    const pageData = filtered.slice(start, end);

    document.getElementById('paginationInfo').textContent = `صفحة ${currentStudentPage} من ${totalPages} (إجمالي ${total} طالب)`;
    document.getElementById('btnPrevPage').disabled = currentStudentPage === 1;
    document.getElementById('btnNextPage').disabled = currentStudentPage === totalPages;

    const btnBulkClass = document.getElementById('btnDownloadClassCards');
    if (btnBulkClass) btnBulkClass.style.display = classId ? 'inline-flex' : 'none';

    if (pageData.length === 0) {
        tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:40px">لا يوجد طلاب يطابقون البحث</td></tr>';
        return;
    }

    pageData.forEach((s, i) => {
        const rfidBadge = s.rfid_uid 
            ? `<span class="badge" style="background:#e0f2fe;color:#0369a1;font-family:monospace;font-size:12px;font-weight:700">🏷️ ${s.rfid_uid}</span>` 
            : `<span style="color:#94a3b8;font-size:12px">غير معرف</span>`;

        tbody.innerHTML += `<tr>
            <td><input type="checkbox" class="check-student" value="${s.id}" onclick="updateBulkBtn('students')"></td>
            <td>${start + i + 1}</td>
            <td>${s.full_name}</td>
            <td>${s.student_number || '—'}</td>
            <td><span class="badge badge-admin">${s.class_name}</span></td>
            <td>${rfidBadge}</td>
            <td style="display:flex;gap:6px">
                <button class="btn btn-ghost btn-sm" onclick="printSingleCard(${s.id})" title="طباعة البطاقة">🖨️</button>
                <button class="btn btn-ghost btn-sm" onclick="openRfidForStudent(${s.id})" title="ربط بطاقة RFID">📡</button>
                <button class="btn btn-ghost btn-sm" onclick="editStudent(${s.id},'${s.full_name.replace(/'/g, "\\'")}',${s.class_id},'${(s.student_number || '')}','${(s.rfid_uid || '')}')" title="تعديل">✏️</button>
                <button class="btn btn-danger btn-sm" onclick="deleteStudent(${s.id},'${s.full_name}')" title="حذف">🗑️</button>
            </td>
        </tr>`;
    });
    document.getElementById('selectAllStudents').checked = false;
    updateBulkBtn('students');
}

function prevPage() { if (currentStudentPage > 1) { currentStudentPage--; loadStudentsAdmin(); } }
function nextPage() { currentStudentPage++; loadStudentsAdmin(); }

function toggleSelectAll(type) {
    const master = document.getElementById(type === 'classes' ? 'selectAllClasses' : 'selectAllStudents');
    const items = document.querySelectorAll(type === 'classes' ? '.check-class' : '.check-student');
    items.forEach(item => item.checked = master.checked);
    updateBulkBtn(type);
}

function updateBulkBtn(type) {
    const checked = document.querySelectorAll(type === 'classes' ? '.check-class:checked' : '.check-student:checked');
    const btn = document.getElementById(type === 'classes' ? 'btnBulkDeleteClasses' : 'btnBulkDeleteStudents');
    btn.style.display = checked.length > 0 ? 'inline-block' : 'none';
}

async function bulkDeleteClasses() {
    const checked = document.querySelectorAll('.check-class:checked');
    if (checked.length === 0) return;
    if (!confirm(`هل أنت متأكد من حذف ${checked.length} صف؟ سيتم حذف جميع طلابهم أيضاً!`)) return;
    
    const ids = Array.from(checked).map(c => c.value);
    const fd = new FormData();
    ids.forEach(id => fd.append('ids[]', id));
    
    const r = await api('bulk_delete_classes', 'POST', fd);
    if (r.success) { toast(r.message); loadInitialData(); } else toast(r.message, 'error');
}

async function bulkDeleteStudents() {
    const checked = document.querySelectorAll('.check-student:checked');
    if (checked.length === 0) return;
    if (!confirm(`هل أنت متأكد من حذف ${checked.length} طالب؟`)) return;
    
    const ids = Array.from(checked).map(c => c.value);
    const fd = new FormData();
    ids.forEach(id => fd.append('ids[]', id));
    
    const r = await api('bulk_delete_students', 'POST', fd);
    if (r.success) { toast(r.message); loadInitialData(); } else toast(r.message, 'error');
}

function onFilterClassChange() { currentStudentPage = 1; loadStudentsAdmin(); }

async function addStudent() {
    const name = document.getElementById('studentName').value.trim();
    const classId = document.getElementById('studentClass').value;
    const num = document.getElementById('studentNum').value.trim();
    const rfid = (document.getElementById('studentRfid') ? document.getElementById('studentRfid').value : '').trim();
    if (!name || !classId) { toast('الاسم والصف مطلوبان', 'error'); return; }
    const fd = new FormData(); 
    fd.append('full_name', name); 
    fd.append('class_id', classId); 
    fd.append('student_number', num);
    fd.append('rfid_uid', rfid);
    const r = await api('add_student', 'POST', fd);
    if (r.success) { 
        toast(r.message); 
        closeModal('modalAddStudent'); 
        document.getElementById('studentName').value = '';
        document.getElementById('studentNum').value = '';
        if (document.getElementById('studentRfid')) document.getElementById('studentRfid').value = '';
        loadInitialData(); 
    } else toast(r.message, 'error');
}

function editStudent(id, name, classId, num, rfid = '') {
    document.getElementById('editStudentId').value = id;
    document.getElementById('editStudentName').value = name;
    document.getElementById('editStudentClass').value = classId;
    document.getElementById('editStudentNum').value = num;
    if (document.getElementById('editStudentRfid')) {
        document.getElementById('editStudentRfid').value = rfid || '';
    }
    openModal('modalEditStudent');
}

async function updateStudent() {
    const fd = new FormData();
    fd.append('id', document.getElementById('editStudentId').value);
    fd.append('full_name', document.getElementById('editStudentName').value.trim());
    fd.append('class_id', document.getElementById('editStudentClass').value);
    fd.append('student_number', document.getElementById('editStudentNum').value.trim());
    if (document.getElementById('editStudentRfid')) {
        fd.append('rfid_uid', document.getElementById('editStudentRfid').value.trim());
    }
    const r = await api('update_student', 'POST', fd);
    if (r.success) { toast(r.message); closeModal('modalEditStudent'); loadInitialData(); } else toast(r.message, 'error');
}

/* ================= RFID CARD MANAGEMENT ================= */
let rfidSerialPort = null;
let rfidSerialReader = null;
let rfidSerialKeepReading = false;

function setRfidSerialStatus(message, type = 'info') {
    const el = document.getElementById('rfidSerialStatus');
    if (!el) return;
    const colors = {
        info: 'var(--text-muted)',
        success: '#15803d',
        error: '#b91c1c',
        warning: '#b45309'
    };
    el.style.color = colors[type] || colors.info;
    el.innerHTML = message;
}

function updateRfidSerialButtons(connected) {
    const connectBtn = document.getElementById('btnConnectRfidReader');
    const disconnectBtn = document.getElementById('btnDisconnectRfidReader');
    if (connectBtn) connectBtn.style.display = connected ? 'none' : 'inline-flex';
    if (disconnectBtn) disconnectBtn.style.display = connected ? 'inline-flex' : 'none';
}

function extractUidFromSerialLine(line) {
    // يدعم مخرجات ESP32 الحالية مثل:
    // [إرسال] مسح بطاقة برقم UID: 69E5CFA2
    // UID: 69 E5 CF A2
    const match = String(line).match(/UID\s*[:=]\s*([0-9A-Fa-f][0-9A-Fa-f\s:-]{5,})/i);
    if (!match) return '';

    const uid = match[1].replace(/[^0-9A-Fa-f]/g, '').toUpperCase();
    return uid.length >= 6 ? uid : '';
}

function applyScannedRfidUid(uid) {
    const input = document.getElementById('rfidCardInput');
    if (!input || !uid) return;

    input.value = uid;
    input.dispatchEvent(new Event('input', { bubbles: true }));

    const studentId = document.getElementById('rfidStudentSelect')?.value;
    document.getElementById('rfidCardStatus').innerHTML = studentId
        ? `<span style="color:#15803d">✅ تم قراءة البطاقة تلقائياً: <strong>${uid}</strong></span>`
        : `<span style="color:#b45309">✅ تم قراءة البطاقة: <strong>${uid}</strong> — اختر الطالب ثم احفظ الربط.</span>`;

    input.focus();
}

async function readRfidSerial() {
    if (!rfidSerialPort?.readable) return;

    const decoder = new TextDecoder();
    let buffer = '';

    try {
        rfidSerialReader = rfidSerialPort.readable.getReader();

        while (rfidSerialKeepReading) {
            const { value, done } = await rfidSerialReader.read();
            if (done) break;
            if (!value) continue;

            buffer += decoder.decode(value, { stream: true });
            const lines = buffer.split(/\r?\n/);
            buffer = lines.pop() || '';

            for (const rawLine of lines) {
                const line = rawLine.trim();
                if (!line) continue;

                console.log('[RFID ESP32]', line);

                const uid = extractUidFromSerialLine(line);
                if (uid) {
                    applyScannedRfidUid(uid);
                    setRfidSerialStatus(`✅ القارئ متصل — آخر بطاقة: <strong>${uid}</strong>`, 'success');
                }
            }
        }
    } catch (error) {
        if (rfidSerialKeepReading) {
            console.error('RFID serial read error:', error);
            setRfidSerialStatus('❌ انقطع الاتصال بقارئ RFID. حاول الاتصال مرة أخرى.', 'error');
        }
    } finally {
        try {
            rfidSerialReader?.releaseLock();
        } catch (_) {}
        rfidSerialReader = null;
    }
}

async function connectRfidReader() {
    if (!('serial' in navigator)) {
        setRfidSerialStatus('❌ المتصفح لا يدعم Web Serial. افتح النظام من Chrome أو Edge على الكمبيوتر.', 'error');
        return;
    }

    if (rfidSerialPort) {
        setRfidSerialStatus('✅ قارئ RFID متصل بالفعل.', 'success');
        updateRfidSerialButtons(true);
        return;
    }

    try {
        setRfidSerialStatus('جاري اختيار منفذ ESP32...', 'info');

        rfidSerialPort = await navigator.serial.requestPort();
        await rfidSerialPort.open({ baudRate: 115200 });

        rfidSerialKeepReading = true;
        updateRfidSerialButtons(true);
        setRfidSerialStatus('✅ تم الاتصال بالـ ESP32. مرر البطاقة الآن.', 'success');

        readRfidSerial();
    } catch (error) {
        console.error('RFID serial connect error:', error);

        if (error?.name === 'NotFoundError') {
            setRfidSerialStatus('لم يتم اختيار منفذ. اضغط اتصال وحاول مرة أخرى.', 'warning');
        } else if (String(error?.message || '').toLowerCase().includes('failed to open')) {
            setRfidSerialStatus('❌ تعذر فتح المنفذ. أغلق Serial Monitor في Arduino IDE ثم حاول مرة أخرى.', 'error');
        } else {
            setRfidSerialStatus('❌ تعذر الاتصال بقارئ RFID: ' + (error?.message || 'خطأ غير معروف'), 'error');
        }

        rfidSerialPort = null;
        rfidSerialKeepReading = false;
        updateRfidSerialButtons(false);
    }
}

async function disconnectRfidReader() {
    rfidSerialKeepReading = false;

    try {
        if (rfidSerialReader) {
            await rfidSerialReader.cancel();
        }
    } catch (_) {}

    try {
        if (rfidSerialPort) {
            await rfidSerialPort.close();
        }
    } catch (error) {
        console.warn('RFID serial close warning:', error);
    }

    rfidSerialReader = null;
    rfidSerialPort = null;
    updateRfidSerialButtons(false);
    setRfidSerialStatus('تم قطع الاتصال. يمكنك الاتصال بالقارئ مرة أخرى عند الحاجة.', 'info');
}

if ('serial' in navigator) {
    navigator.serial.addEventListener('disconnect', (event) => {
        if (rfidSerialPort && event.target === rfidSerialPort) {
            rfidSerialKeepReading = false;
            rfidSerialReader = null;
            rfidSerialPort = null;
            updateRfidSerialButtons(false);
            setRfidSerialStatus('⚠️ تم فصل ESP32 من الكمبيوتر.', 'warning');
        }
    });
}

function openRfidManagerModal(preselectedStudentId = null) {
    const sel = document.getElementById('rfidStudentSelect');
    if (sel) {
        sel.innerHTML = '<option value="">— اختر الطالب —</option>' + 
            allStudents.map(s => {
                const isSel = preselectedStudentId && s.id == preselectedStudentId;
                const rfidNote = s.rfid_uid ? ' [بطاقة: ' + s.rfid_uid + ']' : '';
                return `<option value="${s.id}" data-rfid="${s.rfid_uid || ''}" ${isSel ? 'selected' : ''}>${s.full_name} (${s.class_name || 'بدون صف'})${rfidNote}</option>`;
            }).join('');
    }
    sel.onchange = function() {
        const opt = sel.options[sel.selectedIndex];
        const currentRfid = opt ? opt.getAttribute('data-rfid') || '' : '';
        document.getElementById('rfidCardInput').value = currentRfid;
        document.getElementById('btnUnlinkRfid').style.display = currentRfid ? 'inline-block' : 'none';
        document.getElementById('rfidCardStatus').innerHTML = currentRfid 
            ? `<span style="color:#0369a1">📌 هذا الطالب مربوط حالياً بالبطاقة: <strong>${currentRfid}</strong></span>` 
            : '<span style="color:var(--text-muted)">الطالب ليس لديه بطاقة حالياً. مرر البطاقة أو اكتب الكود.</span>';
    };
    if (preselectedStudentId) {
        sel.dispatchEvent(new Event('change'));
    } else {
        document.getElementById('rfidCardInput').value = '';
        document.getElementById('btnUnlinkRfid').style.display = 'none';
        document.getElementById('rfidCardStatus').innerHTML = '';
    }
    openModal('modalRfidManager');
    setTimeout(() => {
        document.getElementById('rfidCardInput').focus();
    }, 200);
}

function openRfidForStudent(studentId) {
    openRfidManagerModal(studentId);
}

function clearRfidField() {
    document.getElementById('rfidCardInput').value = '';
    document.getElementById('rfidCardInput').focus();
}

async function saveStudentRfid() {
    const studentId = document.getElementById('rfidStudentSelect').value;
    const rfid = document.getElementById('rfidCardInput').value.trim();
    if (!studentId) {
        toast('يرجى اختيار الطالب أولاً', 'error');
        return;
    }
    if (!rfid) {
        toast('يرجى إدخال أو مسح كود بطاقة RFID', 'error');
        return;
    }
    const fd = new FormData();
    fd.append('id', studentId);
    fd.append('rfid_uid', rfid);
    const r = await api('assign_rfid', 'POST', fd);
    if (r.success) {
        toast(r.message);
        closeModal('modalRfidManager');
        loadInitialData();
    } else {
        toast(r.message, 'error');
    }
}

async function unlinkStudentRfid() {
    const studentId = document.getElementById('rfidStudentSelect').value;
    if (!studentId) return;
    if (!confirm('هل أنت متأكد من إلغاء ربط بطاقة RFID بهذا الطالب؟')) return;
    const fd = new FormData();
    fd.append('id', studentId);
    fd.append('rfid_uid', '');
    const r = await api('assign_rfid', 'POST', fd);
    if (r.success) {
        toast(r.message);
        closeModal('modalRfidManager');
        loadInitialData();
    } else {
        toast(r.message, 'error');
    }
}

async function deleteStudent(id, name) {
    if (!confirm('هل أنت متأكد من حذف الطالب ' + name + '؟')) return;
    const fd = new FormData(); fd.append('id', id);
    const r = await api('delete_student', 'POST', fd);
    if (r.success) { toast(r.message); loadInitialData(); } else toast(r.message, 'error');
}

async function openBulkImport() {
    renderFilters();
    document.getElementById('bulkNames').value = '';
    document.getElementById('bulkResult').textContent = '';
    openModal('modalBulkImport');
}

async function bulkImport() {
    const classId = document.getElementById('bulkClassId').value;
    const names = document.getElementById('bulkNames').value.trim();
    if (!classId || !names) { toast('يرجى اختيار الصف ولصق الأسماء', 'error'); return; }
    const btn = document.getElementById('bulkImportBtn');
    btn.disabled = true; btn.textContent = 'جاري المعالجة...';
    const fd = new FormData(); fd.append('class_id', classId); fd.append('names', names);
    const r = await api('bulk_import_students', 'POST', fd);
    btn.disabled = false; btn.textContent = '📥 استيراد الأسماء';
    if (r.success) { toast(r.message); closeModal('modalBulkImport'); loadInitialData(); } else toast(r.message, 'error');
}

let usersCache = [];
async function loadUsers() {
    const r = await apiGet('get_users');
    const tbody = document.getElementById('usersTable');
    usersCache = r.data || [];
    if (!usersCache.length) { tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:40px">لا يوجد مستخدمون</td></tr>'; return; }
    tbody.innerHTML = usersCache.map((u, i) => '<tr><td>' + (i+1) + '</td><td>' + u.full_name + '</td><td>' + u.username + '</td><td>' + (u.role === 'admin' ? 'مدير' : 'إداري') + '</td><td style="white-space:nowrap"><button class="btn btn-ghost btn-sm" onclick="openEditUser(' + u.id + ')" title="تعديل">✏️ تعديل</button> <button class="btn btn-danger btn-sm" onclick="deleteUser(' + u.id + ',\'' + u.full_name + '\')" title="حذف">🗑️</button></td></tr>').join('');
}

function openEditUser(id) {
    const u = usersCache.find(x => x.id == id);
    if (!u) return;
    document.getElementById('editUserId').value = u.id;
    document.getElementById('editUserFullName').value = u.full_name;
    document.getElementById('editUserUsername').value = u.username;
    document.getElementById('editUserPassword').value = '';
    document.getElementById('editUserPasswordConfirm').value = '';
    document.getElementById('editUserRole').value = u.role;
    openModal('modalEditUser');
}

async function saveEditUser() {
    const password = document.getElementById('editUserPassword').value;
    const confirmPassword = document.getElementById('editUserPasswordConfirm').value;
    if (password !== '' && password.length < 8) return toast('كلمة المرور الجديدة يجب أن تكون 8 أحرف على الأقل', 'error');
    if (password !== confirmPassword) return toast('تأكيد كلمة المرور غير مطابق', 'error');
    const fd = new FormData();
    fd.append('id', document.getElementById('editUserId').value);
    fd.append('full_name', document.getElementById('editUserFullName').value.trim());
    fd.append('username', document.getElementById('editUserUsername').value.trim());
    fd.append('password', password);
    fd.append('role', document.getElementById('editUserRole').value);
    const r = await api('edit_user', 'POST', fd);
    if (r.success) { toast(r.message); closeModal('modalEditUser'); loadUsers(); } else toast(r.message, 'error');
}

async function addUser() {
    const fd = new FormData();
    fd.append('full_name', document.getElementById('userFullName').value.trim());
    fd.append('username', document.getElementById('userUsername').value.trim());
    fd.append('password', document.getElementById('userPassword').value);
    fd.append('role', document.getElementById('userRole').value);
    const r = await api('add_user', 'POST', fd);
    if (r.success) { toast(r.message); closeModal('modalAddUser'); loadUsers(); } else toast(r.message, 'error');
}

async function deleteUser(id, name) {
    if (!confirm('حذف المستخدم ' + name + '؟')) return;
    const fd = new FormData(); fd.append('id', id);
    const r = await api('delete_user', 'POST', fd);
    if (r.success) { toast(r.message); loadUsers(); } else toast(r.message, 'error');
}

function createCardHTML(student) {
    const s = cardSettings;
    const hc  = s.header_color || '#4f46e5';
    const tc  = s.text_color   || '#1e293b';
    const sn  = s.school_name  || SITE_NAME;
    const sub = s.school_subtitle || 'نظام الاستدعاء الذكي';
    const showRfid  = s.show_rfid == null ? true : !!parseInt(s.show_rfid);
    const showNum   = s.show_student_number == null ? true : !!parseInt(s.show_student_number);
    const showQr    = s.show_qr == null ? true : !!parseInt(s.show_qr);
    const rfidVal   = student.rfid_uid  || '';
    const numVal    = student.student_number || '—';

    const bodyPadH  = Math.round(s.card_height * 5);
    const bodyPadW  = Math.round(s.card_width  * 5);

    const rfidRow = (showRfid && rfidVal) ? `
        <div class="student-field" style="margin-top:4px;padding:3px 6px;background:#f0f7ff;border-radius:5px;display:inline-block">
            <span class="student-label" style="font-size:${s.font_size - 4}pt;color:#64748b">🏷️ RFID:</span>
            <span style="font-size:${s.font_size - 2}pt;font-weight:800;color:#0369a1;font-family:monospace;letter-spacing:1px">${rfidVal}</span>
        </div>` : '';

    const numRow = showNum ? `
        <div class="student-field">
            <span class="student-label" style="font-size:${s.font_size - 3}pt;color:#64748b">الرقم الطلابي:</span>
            <span class="student-value" style="font-size:${s.font_size}pt;color:${tc}">${numVal}</span>
        </div>` : '';

    const qrBox = showQr ? `
        <div class="id-card-qr-box" id="qr-box-${student.id}" style="width:${s.barcode_size}px;height:${s.barcode_size}px"></div>` : '';

    return `
        <div class="id-card-wrapper" style="width:${s.card_width}in;height:${s.card_height}in">
            <div class="id-card-header" style="font-size:${s.font_size + 1}pt;background:${hc}">${sn}</div>
            <div class="id-card-body" style="padding:${bodyPadH}px ${bodyPadW}px">
                <div class="id-card-info">
                    <div class="student-field">
                        <span class="student-label" style="font-size:${s.font_size - 3}pt;color:#64748b">اسم الطالب:</span>
                        <span class="student-value" style="font-size:${s.font_size + 1}pt;color:${tc}">${student.full_name}</span>
                    </div>
                    <div class="student-field">
                        <span class="student-label" style="font-size:${s.font_size - 3}pt;color:#64748b">الصف:</span>
                        <span class="student-value" style="font-size:${s.font_size}pt;color:${tc}">${student.class_name}</span>
                    </div>
                    ${numRow}
                    ${rfidRow}
                </div>
                ${qrBox}
            </div>
            <div class="id-card-footer" style="font-size:${s.font_size - 3}pt;background:${hc}">${sub}</div>
        </div>`;
}

async function printSingleCard(studentId) {
    const student = allStudents.find(s => s.id == studentId);
    if (student) openPrintWindow([student], 'card');
}

async function printBulk(mode) {
    const classId = document.getElementById('filterClass').value;
    const students = mode === 'class' ? allStudents.filter(s => s.class_id == classId) : allStudents;
    if (students.length === 0) { toast('لا يوجد طلاب لطباعتهم', 'error'); return; }
    const defaultMode = cardSettings.print_mode || 'card';
    openPrintWindow(students, defaultMode);
}

function openPrintWindow(students, initialMode) {
    initialMode = initialMode || cardSettings.print_mode || (students.length === 1 ? 'card' : 'card');
    const printWindow = window.open('', '_blank');
    if (!printWindow) { alert('يرجى السماح بالنوافذ المنبثقة للطباعة'); return; }

    const s = cardSettings;
    const cw = s.card_width || 3.37;
    const ch = s.card_height || 2.125;
    const showQr = s.show_qr == null ? true : !!parseInt(s.show_qr);

    // Build Card Mode HTML (Single/Multi CR80 Pages)
    let cardPagesHtml = '';
    students.forEach(st => {
        cardPagesHtml += '<div class="card-print-page">' + createCardHTML(st) + '</div>';
    });

    // Build Sheet Mode HTML (A4 6 cards per page)
    let sheetPagesHtml = '';
    for (let i = 0; i < students.length; i += 6) {
        const chunk = students.slice(i, i + 6);
        sheetPagesHtml += '<table class="bulk-print-table">';
        for (let j = 0; j < chunk.length; j += 2) {
            sheetPagesHtml += '<tr><td>' + (chunk[j] ? createCardHTML(chunk[j]) : '') + '</td><td>' + (chunk[j+1] ? createCardHTML(chunk[j+1]) : '') + '</td></tr>';
        }
        sheetPagesHtml += '</table>';
        if (i + 6 < students.length) sheetPagesHtml += '<div class="page-break"></div>';
    }

    const currentStyles = Array.from(document.querySelectorAll('style')).map(st => st.innerHTML).join('\n');

    const qrInitCode = showQr ? 
        'students.forEach(s => { const el = document.getElementById("qr-box-" + s.id); if(el && !el.children.length) new QRCode(el, {text:"' + SITE_BASE + '/call.php?code=" + s.barcode, width:' + (s.barcode_size - 8) + ', height:' + (s.barcode_size - 8) + ', correctLevel:1}); });'
        : '';

    const html = '<!DOCTYPE html>' +
        '<html lang="ar" dir="rtl"><head><meta charset="UTF-8">' +
        '<title>طباعة البطاقات الذكية</title>' +
        '<link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">' +
        '<style>' + currentStyles +
        '* { box-sizing: border-box; }' +
        'body { margin: 0; padding: 0; font-family: "Tajawal", Tahoma, sans-serif; direction: rtl; background: #f1f5f9; }' +
        '.print-toolbar { background: #1e293b; color: white; padding: 12px 20px; display: flex; align-items: center; justify-content: space-between; gap: 15px; position: sticky; top: 0; z-index: 9999; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }' +
        '.toolbar-group { display: flex; align-items: center; gap: 10px; }' +
        '.btn-tb { border: none; padding: 8px 16px; border-radius: 6px; font-family: inherit; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 6px; }' +
        '.btn-tb-primary { background: #2563eb; color: white; }' +
        '.btn-tb-primary:hover { background: #1d4ed8; }' +
        '.btn-tb-mode { background: #334155; color: #e2e8f0; }' +
        '.btn-tb-mode.active { background: #059669; color: white; }' +
        '.tb-tip { background: #0f172a; border-bottom: 1px solid #334155; padding: 10px 20px; font-size: 12px; color: #94a3b8; line-height: 1.6; }' +
        '.tb-tip b { color: #38bdf8; }' +
        'body.mode-card .view-sheet { display: none !important; }' +
        'body.mode-card .view-card { display: block; padding: 20px; }' +
        'body.mode-card .card-print-page { width: ' + cw + 'in; height: ' + ch + 'in; margin: 15px auto; box-shadow: 0 4px 14px rgba(0,0,0,0.12); background: white; border-radius: 8px; overflow: hidden; }' +
        'body.mode-sheet .view-card { display: none !important; }' +
        'body.mode-sheet .view-sheet { display: block; padding: 20px; }' +
        'body.mode-sheet .bulk-print-table { width: 100%; max-width: 210mm; margin: 0 auto 20px; border-collapse: separate; border-spacing: 8mm; background: white; padding: 10mm; box-shadow: 0 4px 14px rgba(0,0,0,0.1); border-radius: 8px; }' +
        'body.mode-sheet .bulk-print-table td { vertical-align: top; width: 50%; padding: 0; }' +
        'body.mode-sheet .id-card-wrapper { margin: 0 auto; box-shadow: none; border: 1px solid #e2e8f0; }' +
        'body.mode-sheet .page-break { page-break-after: always; height: 1px; }' +
        '@media print {' +
        '  .no-print { display: none !important; }' +
        '  body.mode-card { background: white !important; margin: 0 !important; padding: 0 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }' +
        '  @page { margin: 0 !important; }' +
        '  body.mode-card .view-card { padding: 0 !important; }' +
        '  body.mode-card .card-print-page { width: ' + cw + 'in !important; height: ' + ch + 'in !important; margin: 0 !important; padding: 0 !important; box-shadow: none !important; border-radius: 0 !important; border: none !important; page-break-after: always !important; break-after: page !important; page-break-inside: avoid !important; break-inside: avoid !important; display: flex !important; }' +
        '  body.mode-card .card-print-page:last-child { page-break-after: avoid !important; break-after: avoid !important; }' +
        '  body.mode-card .id-card-wrapper { width: 100% !important; height: 100% !important; border: none !important; border-radius: 0 !important; box-shadow: none !important; margin: 0 !important; }' +
        '  body.mode-sheet { background: white !important; padding: 0 !important; margin: 0 !important; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }' +
        '  body.mode-sheet .view-sheet { padding: 0 !important; }' +
        '  body.mode-sheet .bulk-print-table { box-shadow: none !important; padding: 0 !important; margin: 0 auto !important; }' +
        '  body.mode-sheet .id-card-wrapper { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }' +
        '}' +
        '</style></head>' +
        '<body class="mode-' + initialMode + '">' +
        '<div class="print-toolbar no-print">' +
        '  <div class="toolbar-group">' +
        '    <button class="btn-tb btn-tb-primary" onclick="window.print()">🖨️ طباعة الآن (Print)</button>' +
        '    <button class="btn-tb btn-tb-mode ' + (initialMode === 'card' ? 'active' : '') + '" id="btnModeCard" onclick="switchMode(\'card\')">💳 طابعة كروت (CR80 / Zebra)</button>' +
        '    <button class="btn-tb btn-tb-mode ' + (initialMode === 'sheet' ? 'active' : '') + '" id="btnModeSheet" onclick="switchMode(\'sheet\')">📄 ورق عادي (A4 - 6 بطاقات)</button>' +
        '  </div>' +
        '  <div style="font-size:13px;color:#cbd5e1">عدد البطاقات: <b>' + students.length + '</b></div>' +
        '</div>' +
        '<div class="tb-tip no-print">' +
        '  💡 <b>إرشادات الطباعة على طابعة البطاقات (Zebra / Evolis):</b> اختر طابعتك، واجعل الهوامش <b>(Margins: None / 0)</b> وتأكد من تفعيل <b>(Background graphics / رسومات الخلفية)</b> لتُطبع البطاقة بمقاس CR-80 مباشرة.' +
        '</div>' +
        '<div class="view-card">' + cardPagesHtml + '</div>' +
        '<div class="view-sheet">' + sheetPagesHtml + '</div>' +
        '<script src="' + SITE_BASE + '/assets/js/qrcode.min.js"><\/script>' +
        '<script>' +
        'const students = ' + JSON.stringify(students) + ';' +
        'function switchMode(m) {' +
        '  document.body.className = "mode-" + m;' +
        '  document.getElementById("btnModeCard").classList.toggle("active", m === "card");' +
        '  document.getElementById("btnModeSheet").classList.toggle("active", m === "sheet");' +
        '}' +
        'function initQRCodes() { ' + qrInitCode + ' }' +
        'window.onload = () => {' +
        '  if(typeof QRCode === "undefined"){ document.querySelectorAll("script").forEach(s => { if(s.src.includes("qrcode")) s.onload = () => { initQRCodes(); setTimeout(() => window.print(), 800); }; }); } else { initQRCodes(); setTimeout(() => window.print(), 800); }' +
        '};' +
        '<\/script></body></html>';

    printWindow.document.write(html);
    printWindow.document.close();
}

window.downloadClassCards = () => printBulk('class');
window.downloadAllCards = () => printBulk('all');

async function loadDashboard() {
    const r = await apiGet('get_today_log');
    const body = document.getElementById('dashLogBody');
    if (!r.success || !r.data.length) { body.innerHTML = '<div class="empty-state"><h3>لا توجد استدعاءات اليوم</h3></div>'; return; }
    body.innerHTML = '<div class="table-wrap"><table><thead><tr><th>الوقت</th><th>الطالب</th><th>الصف</th></tr></thead><tbody>' + r.data.slice(0,10).map(d => '<tr><td>' + formatTime(d.call_time) + '</td><td>' + d.student_name + '</td><td>' + d.class_name + '</td></tr>').join('') + '</tbody></table></div>';
}

async function loadLog() {
    const r = await apiGet('get_today_log');
    const body = document.getElementById('logBody');
    if (!r.data?.length) { body.innerHTML = '<div class="empty-state"><h3>السجل فارغ اليوم</h3></div>'; return; }
    body.innerHTML = '<div class="table-wrap"><table><thead><tr><th>الوقت</th><th>الطالب</th><th>الصف</th><th>بواسطة</th></tr></thead><tbody>' + r.data.map(d => '<tr><td>' + formatTime(d.call_time) + '</td><td>' + d.student_name + '</td><td>' + d.class_name + '</td><td>' + d.called_by_name + '</td></tr>').join('') + '</tbody></table></div>';
}

async function resetCalls() {
    if (!confirm('تصفير جميع الاستدعاءات؟')) return;
    const r = await api('reset_calls', 'POST', new FormData());
    if (r.success) { alert('تم تصفير الاستدعاءات بنجاح'); loadDashboard(); loadLog(); } else alert(r.message);
}

function openRenameClass(id, name, grade) {
    document.getElementById('renameClassId').value = id;
    document.getElementById('renameClassName').value = name;
    document.getElementById('renameClassGrade').value = grade;
    openModal('modalRenameClass');
}

async function renameClass() {
    const fd = new FormData(); fd.append('id', document.getElementById('renameClassId').value);
    fd.append('name', document.getElementById('renameClassName').value.trim());
    fd.append('grade', document.getElementById('renameClassGrade').value.trim());
    const r = await api('rename_class', 'POST', fd);
    if (r.success) { toast(r.message); closeModal('modalRenameClass'); loadClasses(); } else toast(r.message, 'error');
}

async function generateReport() {
    const from = document.getElementById('reportFrom').value;
    const to = document.getElementById('reportTo').value;
    if (!from || !to) { toast('يرجى تحديد التاريخ', 'error'); return; }
    
    const res = await apiGet('report', { from, to });
    const area = document.getElementById('reportResultArea');
    const btnPDF = document.getElementById('btnExportPDF');
    
    if (res.success && res.data.length > 0) {
        btnPDF.style.display = 'inline-flex';
        let html = `
            <div id="report-print-content" style="padding:20px; direction:rtl; text-align:right; font-family:'Tajawal', sans-serif; letter-spacing:0;">
                <div style="text-align:center;margin-bottom:30px;border-bottom:2px solid #4f46e5;padding-bottom:15px">
                    <h1 style="color:#4f46e5;margin-bottom:5px">${SITE_NAME}</h1>
                    <h2 style="color:#666">تقرير استدعاءات الطلاب</h2>
                    <p style="color:#888">الفترة من ${from} إلى ${to}</p>
                </div>
                <div class="table-wrap">
                    <table style="width:100%;border-collapse:collapse; direction:rtl; text-align:right;">
                        <thead>
                            <tr style="background:#f1f5f9">
                                <td style="padding:12px;border:1px solid #ddd;font-weight:bold;text-align:right">التاريخ</td>
                                <td style="padding:12px;border:1px solid #ddd;font-weight:bold;text-align:right">الوقت</td>
                                <td style="padding:12px;border:1px solid #ddd;font-weight:bold;text-align:right">اسم الطالب</td>
                                <td style="padding:12px;border:1px solid #ddd;font-weight:bold;text-align:right">الصف</td>
                                <td style="padding:12px;border:1px solid #ddd;font-weight:bold;text-align:right">المستدعي</td>
                            </tr>
                        </thead>
                        <tbody>
                            ${res.data.map(d => `
                                <tr>
                                    <td style="padding:10px;border:1px solid #ddd;text-align:right">${d.call_date}</td>
                                    <td style="padding:10px;border:1px solid #ddd;text-align:right">${formatTime(d.call_time)}</td>
                                    <td style="padding:10px;border:1px solid #ddd;text-align:right;font-weight:700">${d.student_name}</td>
                                    <td style="padding:10px;border:1px solid #ddd;text-align:right">${d.class_name}</td>
                                    <td style="padding:10px;border:1px solid #ddd;text-align:right">${d.called_by}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                </div>
                <div style="margin-top:30px;text-align:left;font-size:12px;color:#999">
                    تم استخراج التقرير في: ${new Date().toLocaleString('ar-SA')}
                </div>
            </div>
        `;
        area.innerHTML = html;
    } else {
        btnPDF.style.display = 'none';
        area.innerHTML = '<div style="text-align:center;padding:60px;color:var(--text-muted)"><div style="font-size:48px;margin-bottom:15px">📭</div>لا توجد بيانات لهذه الفترة</div>';
    }
}

async function exportReportPDF() {
    const element = document.getElementById('report-print-content');
    const from = document.getElementById('reportFrom').value;
    const to = document.getElementById('reportTo').value;
    
    const opt = {
        margin:       10,
        filename:     `Report_${from}_to_${to}.pdf`,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };

    html2pdf().set(opt).from(element).save();
}

function formatTime(ts) {
    if (!ts) return '—';
    // Replace space with T to make it ISO compliant for better browser support
    const dateStr = ts.includes(' ') ? ts.replace(' ', 'T') : ts;
    const d = new Date(dateStr);
    
    // Fallback for very old browsers or weird formats
    if (isNaN(d.getTime())) {
        // Try to extract time manually if it's HH:MM:SS
        const parts = ts.split(' ');
        const timePart = parts.length > 1 ? parts[1] : parts[0];
        if (timePart.includes(':')) {
            return timePart.split(':').slice(0, 2).join(':');
        }
        return ts;
    }
    
    return d.toLocaleTimeString('ar-EG', { hour: '2-digit', minute: '2-digit' });
}

initPage();
</script>
</body>
</html>
