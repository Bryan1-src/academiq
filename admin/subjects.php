<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('admin');
$db=getDB();$pageTitle='Subjects';$activePage='subjects';$msg='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    if(($_POST['action']??'')==='add'){
        $name=trim($_POST['name']??'');$code=strtoupper(trim($_POST['code']??''));
        $tid=(int)($_POST['teacher_id']??0)?:(null);
        if($name&&$code){
            try{$db->prepare("INSERT INTO subjects(name,code,teacher_id)VALUES(?,?,?)")->execute([$name,$code,$tid]);
                $msg=alertHtml('success',"Subject <strong>$name</strong> added.");}
            catch(PDOException $e){$msg=alertHtml('error',$e->getMessage());}
        }else{$msg=alertHtml('error','Name and code required.');}
    }
    if(($_POST['action']??'')==='delete'){
        $db->prepare("DELETE FROM subjects WHERE id=?")->execute([(int)$_POST['subject_id']]);
        $msg=alertHtml('success','Subject deleted.');
    }
    if(($_POST['action']??'')==='assign'){
        $db->prepare("UPDATE subjects SET teacher_id=? WHERE id=?")->execute([(int)$_POST['teacher_id']?:null,(int)$_POST['subject_id']]);
        $msg=alertHtml('success','Teacher assigned.');
    }
}
include __DIR__.'/../includes/header.php';
$termId=(int)($activeTerm['id']??1);
$subjects=getAllSubjects($db);
$teachers=$db->query("SELECT t.id,u.full_name FROM teachers t JOIN users u ON u.id=t.user_id ORDER BY u.full_name")->fetchAll();
?>
<?=$msg?>
<div style="display:flex;justify-content:flex-end;margin-bottom:20px">
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('add-modal').style.display='flex'"><i class="fas fa-plus"></i> Add Subject</button>
</div>
<?php
// Get classes for each subject
$subjectClasses=[];
foreach($subjects as $s){
    $cls=$db->prepare("SELECT c.id,c.name FROM classes c JOIN class_subjects cs ON cs.class_id=c.id WHERE cs.subject_id=? ORDER BY c.name");
    $cls->execute([$s['id']]);
    $subjectClasses[$s['id']]=$cls->fetchAll();
}
?>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Code</th><th>Subject</th><th>Classes</th><th>Assigned Teacher</th><th class="center">Marks T<?=$activeTerm['term_number']??''?></th><th class="center">Avg</th><th>Assign Teacher</th><th></th></tr></thead>
      <tbody>
        <?php foreach($subjects as $s):
          $mc=$db->prepare("SELECT COUNT(*) FROM marks WHERE subject_id=? AND term_id=?");
          $mc->execute([$s['id'],$termId]);$mc=$mc->fetchColumn();
          $av=$db->prepare("SELECT ROUND(AVG((test_score+assignment+exam_score)/120*100),1) FROM marks WHERE subject_id=? AND term_id=?");
          $av->execute([$s['id'],$termId]);$av=$av->fetchColumn();
          $classesForSubj=$subjectClasses[$s['id']]??[];
        ?>
        <tr>
          <td><span class="badge badge-purple"><?=clean($s['code'])?></span></td>
          <td><strong><?=clean($s['name'])?></strong></td>
          <td>
            <?php if(!empty($classesForSubj)): ?>
              <div style="display:flex;flex-wrap:wrap;gap:3px">
                <?php foreach($classesForSubj as $c): ?><span class="badge badge-blue" style="font-size:.65rem"><?=clean($c['name'])?></span><?php endforeach; ?>
              </div>
            <?php else: ?>
              <span class="text-muted" style="font-size:.75rem">Not assigned</span>
            <?php endif; ?>
          </td>
          <td><?=$s['teacher_name']?clean($s['teacher_name']):'<span class="text-muted">Unassigned</span>'?></td>
          <td class="center"><?=$mc?></td>
          <td class="center"><?=$av?$av.'%':'–'?></td>
          <td>
            <form method="POST" style="display:flex;gap:6px">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
              <input type="hidden" name="action" value="assign">
              <input type="hidden" name="subject_id" value="<?=$s['id']?>">
              <select class="select-field" name="teacher_id" style="padding:5px 8px;font-size:.8rem">
                <option value="">–</option>
                <?php foreach($teachers as $t): ?>
                <option value="<?=$t['id']?>" <?=$t['id']==$s['teacher_id']?'selected':''?>><?=clean($t['full_name'])?></option>
                <?php endforeach; ?>
              </select>
              <button class="btn btn-success btn-sm">Save</button>
            </form>
          </td>
          <td>
            <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
              <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="subject_id" value="<?=$s['id']?>">
              <button class="btn btn-danger btn-sm"><i class="fas fa-times"></i></button>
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
      <h3>Add Subject</h3><button onclick="document.getElementById('add-modal').style.display='none'" style="background:none;border:none;color:var(--text2);cursor:pointer;font-size:1.2rem"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label class="field-label">Subject Name *</label><input class="input-field" name="name" required></div>
      <div class="form-group"><label class="field-label">Code *</label><input class="input-field" name="code" required placeholder="e.g. MATH" style="text-transform:uppercase"></div>
      <div class="form-group"><label class="field-label">Assign Teacher</label>
        <select class="select-field" name="teacher_id"><option value="">–</option>
          <?php foreach($teachers as $t): ?><option value="<?=$t['id']?>"><?=clean($t['full_name'])?></option><?php endforeach; ?>
        </select>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:10px">
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('add-modal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-accent btn-sm">Add Subject</button>
      </div>
    </form>
  </div>
</div>
<?php include __DIR__.'/../includes/footer.php'; ?>
