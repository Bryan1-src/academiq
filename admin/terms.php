<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('admin');
$db=getDB();$pageTitle='Terms';$activePage='terms';$msg='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    if(($_POST['action']??'')==='add'){
        $tn=(int)$_POST['term_number'];$yr=(int)$_POST['academic_year'];
        $sd=$_POST['start_date']??null;$ed=$_POST['end_date']??null;
        try{$db->prepare("INSERT INTO terms(term_number,academic_year,start_date,end_date)VALUES(?,?,?,?)")->execute([$tn,$yr,$sd,$ed]);$msg=alertHtml('success',"Term $tn added.");}
        catch(PDOException $e){$msg=alertHtml('error',$e->getMessage());}
    }
    if(($_POST['action']??'')==='activate'){
        $db->query("UPDATE terms SET is_active=0");
        $db->prepare("UPDATE terms SET is_active=1 WHERE id=?")->execute([(int)$_POST['term_id']]);
        $msg=alertHtml('success','Active term updated.');
    }
    if(($_POST['action']??'')==='delete'){$db->prepare("DELETE FROM terms WHERE id=?")->execute([(int)$_POST['term_id']]);$msg=alertHtml('success','Term deleted.');}
}
include __DIR__.'/../includes/header.php';
$terms=getAllTerms($db);
?>
<?=$msg?>
<div style="display:flex;justify-content:flex-end;margin-bottom:20px">
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('add-modal').style.display='flex'">+ Add Term</button>
</div>
<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Term</th><th>Year</th><th>Start</th><th>End</th><th class="center">Status</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach($terms as $t): ?>
        <tr>
          <td><strong>Term <?=$t['term_number']?></strong></td>
          <td><?=$t['academic_year']?></td>
          <td><?=$t['start_date']??'–'?></td>
          <td><?=$t['end_date']??'–'?></td>
          <td class="center"><?=$t['is_active']?'<span class="badge badge-green">Active</span>':'<span class="badge" style="background:var(--surface3);color:var(--text2)">Inactive</span>'?></td>
          <td style="display:flex;gap:6px">
            <?php if(!$t['is_active']): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="activate"><input type="hidden" name="term_id" value="<?=$t['id']?>">
              <button class="btn btn-success btn-sm">Set Active</button>
            </form>
            <?php endif; ?>
            <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="term_id" value="<?=$t['id']?>">
              <button class="btn btn-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<div id="add-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:28px;width:420px;max-width:95vw">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
      <h3>Add Term</h3><button onclick="document.getElementById('add-modal').style.display='none'" style="background:none;border:none;color:var(--text2);cursor:pointer;font-size:1.2rem">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?=csrfToken()?>"><input type="hidden" name="action" value="add">
      <div class="form-row">
        <div class="form-group"><label class="field-label">Term Number</label><select class="select-field" name="term_number"><option>1</option><option>2</option><option>3</option></select></div>
        <div class="form-group"><label class="field-label">Academic Year</label><input class="input-field" name="academic_year" type="number" value="2025" min="2020" max="2030"></div>
      </div>
      <div class="form-row">
        <div class="form-group"><label class="field-label">Start Date</label><input class="input-field" type="date" name="start_date"></div>
        <div class="form-group"><label class="field-label">End Date</label><input class="input-field" type="date" name="end_date"></div>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:10px">
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('add-modal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-accent btn-sm">Add Term</button>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
