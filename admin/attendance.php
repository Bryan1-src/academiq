<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('admin');
$db=getDB();$pageTitle='Attendance';$activePage='attendance';
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);
$rows=$db->prepare("
    SELECT s.id,u.full_name,c.name AS class_name,
           COALESCE(a.days_present,0) AS present,COALESCE(a.total_days,48) AS total,
           ROUND(COALESCE(a.days_present,0)/COALESCE(a.total_days,48)*100,1) AS pct
    FROM students s JOIN users u ON u.id=s.user_id JOIN classes c ON c.id=s.class_id
    LEFT JOIN attendance a ON a.student_id=s.id AND a.term_id=?
    ORDER BY pct DESC
");
$rows->execute([$termId]);$rows=$rows->fetchAll();
$avgAtt=count($rows)?round(array_sum(array_column($rows,'pct'))/count($rows),1):0;
?>
<div class="stats-grid" style="margin-bottom:24px">
  <div class="stat-card"><div class="stat-label">Average Attendance</div><div class="stat-value" style="color:<?=$avgAtt>=80?'var(--green)':'var(--amber)'?>"><?=$avgAtt?>%</div><div class="stat-icon"><i class="fas fa-clipboard-list"></i></div></div>
  <div class="stat-card"><div class="stat-label">Good ≥80%</div><div class="stat-value" style="color:var(--green)"><?=count(array_filter($rows,fn($r)=>$r['pct']>=80))?></div><div class="stat-icon"><i class="fas fa-check-circle"></i></div></div>
  <div class="stat-card"><div class="stat-label">Fair 60–79%</div><div class="stat-value" style="color:var(--amber)"><?=count(array_filter($rows,fn($r)=>$r['pct']>=60&&$r['pct']<80))?></div><div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div></div>
  <div class="stat-card"><div class="stat-label">Poor <60%</div><div class="stat-value" style="color:var(--red)"><?=count(array_filter($rows,fn($r)=>$r['pct']<60))?></div><div class="stat-icon"><i class="fas fa-times-circle"></i></div></div>
</div>
<div class="card">
  <div class="card-header"><h3 class="card-title">Attendance – Term <?=$activeTerm['term_number']??''?></h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Student</th><th>Class</th><th class="center">Present</th><th class="center">Total</th><th>Percentage</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
        <tr>
          <td><strong><?=clean($r['full_name'])?></strong></td>
          <td><span class="badge badge-blue"><?=clean($r['class_name'])?></span></td>
          <td class="center"><?=$r['present']?></td>
          <td class="center"><?=$r['total']?></td>
          <td>
            <div style="display:flex;align-items:center;gap:8px">
              <div class="progress-wrap" style="width:90px">
                <div class="progress-bar" style="width:<?=$r['pct']?>%;background:<?=$r['pct']>=80?'var(--green)':($r['pct']>=60?'var(--amber)':'var(--red)')?>"></div>
              </div>
              <span style="font-size:.85rem"><?=$r['pct']?>%</span>
            </div>
          </td>
          <td><?=attendanceBadge((float)$r['pct'])?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
