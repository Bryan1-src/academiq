<?php
require_once __DIR__.'/../includes/auth.php';
require_once __DIR__.'/../includes/functions.php';
requireRole('admin');
$db=getDB();$pageTitle='Teachers';$activePage='teachers';$msg='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    csrfVerify();
    if(($_POST['action']??'')==='add'){
        $username=trim($_POST['username']??'');
        $fullName=trim($_POST['full_name']??'');
        $email=trim($_POST['email']??'');
        $password=$_POST['password']??'';
        $subjectId=(int)($_POST['subject_id']??0);
        
        if($username&&$fullName&&$email&&$password&&$subjectId){
            try{
                $hashed=password_hash($password,PASSWORD_DEFAULT);
                $db->beginTransaction();
                $db->prepare("INSERT INTO users(username,full_name,email,password_hash,role_id)VALUES(?,?,?,?,2)")->execute([$username,$fullName,$email,$hashed]);
                $userId=$db->lastInsertId();
                $db->prepare("INSERT INTO teachers(user_id)VALUES(?)")->execute([$userId]);
                $teacherId=$db->lastInsertId();
                if($subjectId){
                    $db->prepare("UPDATE subjects SET teacher_id=? WHERE id=?")->execute([$teacherId,$subjectId]);
                }
                $db->commit();
                $msg=alertHtml('success',"Teacher <strong>$fullName</strong> added.");
            }catch(PDOException $e){$msg=alertHtml('error',$e->getMessage());}
        }else{$msg=alertHtml('error','All fields required.');}
    }
    if(($_POST['action']??'')==='delete'){
        $teacherId=(int)($_POST['teacher_id']??0);
        if($teacherId){
            try{
                $db->beginTransaction();
                $teacher=$db->prepare("SELECT user_id FROM teachers WHERE id=?")->fetch($teacherId);
                $db->prepare("DELETE FROM teachers WHERE id=?")->execute([$teacherId]);
                if($teacher){$db->prepare("DELETE FROM users WHERE id=?")->execute([$teacher['user_id']]);}
                $db->commit();
                $msg=alertHtml('success','Teacher deleted.');
            }catch(PDOException $e){$msg=alertHtml('error',$e->getMessage());}
        }
    }
}

$teachers=$db->query("
    SELECT t.id,u.username,u.full_name,u.email,s.name AS subject_name
    FROM teachers t
    JOIN users u ON u.id=t.user_id
    LEFT JOIN subjects s ON s.teacher_id=t.id
    ORDER BY u.full_name
")->fetchAll();

$subjects=$db->query("SELECT id,name FROM subjects ORDER BY name")->fetchAll();

include __DIR__.'/../includes/header.php';
?>
<?=$msg?>
<div style="display:flex;justify-content:flex-end;margin-bottom:20px">
  <button class="btn btn-accent btn-sm" onclick="document.getElementById('add-modal').style.display='flex'"><i class="fas fa-plus"></i> Add Teacher</button>
</div>

<div class="grid-3">
<?php foreach($teachers as $t):?>
  <div class="teacher-card">
    <div class="teacher-card-header">
      <div class="teacher-avatar"><?=mb_substr($t['full_name'],0,1)?></div>
      <div class="teacher-info">
        <div class="teacher-name"><?=clean($t['full_name'])?></div>
        <div class="teacher-username">@<?=clean($t['username'])?></div>
      </div>
    </div>
    <div class="teacher-details">
      <div class="teacher-detail"><i class="fas fa-envelope"></i> <?=clean($t['email'])?></div>
      <div class="teacher-detail"><i class="fas fa-book"></i> <?=clean($t['subject_name']??'Not assigned')?></div>
    </div>
    <div class="teacher-actions">
      <form method="POST" style="display:inline" onsubmit="return confirmDelete()">
        <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="teacher_id" value="<?=$t['id']?>">
        <button class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Delete</button>
      </form>
    </div>
  </div>
<?php endforeach;?>
</div>

<?php if(empty($teachers)):?>
<div class="card">
  <div class="empty-state"><span class="empty-icon"><i class="fas fa-user-tie"></i></span><h3>No teachers found</h3></div>
</div>
<?php endif;?>

<div id="add-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.6);backdrop-filter:blur(4px);z-index:1000;align-items:center;justify-content:center">
  <div style="background:var(--surface);border:1px solid var(--border);border-radius:18px;padding:28px;width:420px;max-width:95vw">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
      <h3>Add Teacher</h3><button onclick="document.getElementById('add-modal').style.display='none'" style="background:none;border:none;color:var(--text2);cursor:pointer;font-size:1.2rem"><i class="fas fa-times"></i></button>
    </div>
    <form method="POST">
      <input type="hidden" name="csrf_token" value="<?=csrfToken()?>">
      <input type="hidden" name="action" value="add">
      <div class="form-group"><label class="field-label">Username *</label><input class="input-field" name="username" required></div>
      <div class="form-group"><label class="field-label">Full Name *</label><input class="input-field" name="full_name" required></div>
      <div class="form-group"><label class="field-label">Email *</label><input class="input-field" name="email" type="email" required></div>
      <div class="form-group"><label class="field-label">Password *</label><input class="input-field" name="password" type="password" required></div>
      <div class="form-group"><label class="field-label">Subject *</label>
        <select class="select-field" name="subject_id" required>
          <option value="">– Select –</option>
          <?php foreach($subjects as $s):?><option value="<?=$s['id']?>"><?=clean($s['name'])?></option><?php endforeach;?>
        </select>
      </div>
      <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:10px">
        <button type="button" class="btn btn-ghost btn-sm" onclick="document.getElementById('add-modal').style.display='none'">Cancel</button>
        <button type="submit" class="btn btn-accent btn-sm">Add Teacher</button>
      </div>
    </form>
  </div>
</div>

<style>
.teacher-card{background:var(--surface);border:1px solid var(--border);border-radius:var(--radius);padding:20px;transition:transform .2s,border-color .2s}
.teacher-card:hover{transform:translateY(-2px);border-color:var(--accent)}
.teacher-card-header{display:flex;align-items:center;gap:14px;margin-bottom:16px}
.teacher-avatar{width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,var(--accent),var(--accent2));display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:700;color:#fff;flex-shrink:0}
.teacher-info{flex:1}
.teacher-name{font-weight:700;font-size:1.05rem;color:var(--text)}
.teacher-username{font-size:.8rem;color:var(--text3)}
.teacher-details{margin-bottom:16px}
.teacher-detail{display:flex;align-items:center;gap:8px;font-size:.85rem;color:var(--text3);margin-bottom:6px}
.teacher-detail i{width:16px;color:var(--accent)}
.teacher-actions{padding-top:12px;border-top:1px solid var(--border)}
</style>
<?php include __DIR__.'/../includes/footer.php';?>
