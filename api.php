<?php
/*
 ╔══════════════════════════════════════════════════════════╗
 ║  SVSM Spencer Plaza — PHP Backend v3                     ║
 ║  JSON file storage — No MySQL needed                     ║
 ╚══════════════════════════════════════════════════════════╝
*/
// Suppress all PHP warnings/notices so they don't break JSON output
error_reporting(0);
ini_set('display_errors', '0');
ob_start(); // buffer any accidental output

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if($_SERVER['REQUEST_METHOD']==='OPTIONS'){ob_end_clean();http_response_code(200);exit;}

define('DATA_DIR',__DIR__.'/data/');
if(!is_dir(DATA_DIR)) mkdir(DATA_DIR,0755,true);

define('F_USERS',    DATA_DIR.'users.json');
define('F_TXNS',     DATA_DIR.'transactions.json');
define('F_AUDIT',    DATA_DIR.'audit.json');
define('F_TARGETS',  DATA_DIR.'targets.json');
define('F_BRANCHES', DATA_DIR.'branches.json');
define('F_CATS',     DATA_DIR.'categories.json');
define('F_LEDGER',   DATA_DIR.'ledger.json');
define('F_INVENTORY',DATA_DIR.'inventory.json');
define('F_BANKS',    DATA_DIR.'bank_accounts.json');

function rj($f,$d=[]){if(!file_exists($f))return $d;$r=json_decode(file_get_contents($f),true);return $r!==null?$r:$d;}
function wj($f,$d){file_put_contents($f,json_encode($d,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));}
function ok($d=[],$m='ok'){ob_clean();echo json_encode(['status'=>'ok','msg'=>$m,'data'=>$d]);exit;}
function fail($m='Error'){ob_clean();echo json_encode(['status'=>'error','msg'=>$m]);exit;}
function ts(){return date('c');}
function uid(){return uniqid('',true);}
function auditLog($user,$name,$action,$detail){
  $a=rj(F_AUDIT);
  array_unshift($a,['ts'=>ts(),'user'=>$user,'name'=>$name,'action'=>$action,'detail'=>$detail]);
  wj(F_AUDIT,array_slice($a,0,500));
}

/* ── SEED ─────────────────────────────────────────── */
if(!file_exists(F_USERS)||count(rj(F_USERS))<1){
  wj(F_USERS,[
    ['id'=>'superadmin','name'=>'Super Admin',  'phone'=>'+91 98765 00000','role'=>'superadmin','dept'=>'Management','pass'=>'superadmin123','branch'=>'HQ'],
    ['id'=>'admin001',  'name'=>'Admin User',   'phone'=>'+91 98765 43210','role'=>'admin',     'dept'=>'Management','pass'=>'admin123',     'branch'=>'HQ'],
    ['id'=>'emp001',    'name'=>'Priya Sharma', 'phone'=>'+91 98765 11111','role'=>'employee',  'dept'=>'Sales',     'pass'=>'emp123',       'branch'=>'HQ'],
  ]);
}
if(!file_exists(F_BRANCHES)||count(rj(F_BRANCHES))<1){
  wj(F_BRANCHES,[
    ['id'=>'HQ','name'=>'Spencer Plaza','code'=>'HQ-001','city'=>'Chennai','state'=>'Tamil Nadu','manager'=>'Admin User','phone'=>'+91 44 1234 5678','address'=>'Spencer Plaza, Anna Salai, Chennai - 600002'],
  ]);
}
if(!file_exists(F_CATS)||!is_array(rj(F_CATS))||count(rj(F_CATS))<1){
  wj(F_CATS,[
    'income'=>[
      'Sales Revenue' =>['Parts Sale','Service Charge','AMC','Installation','Other Sale'],
      'Service Income'=>['Repair','Maintenance','Calibration','Annual Contract'],
      'Commission'    =>['Sales Commission','Referral','Agency'],
      'Other Income'  =>['Rental','Refund','Cashback','Misc'],
    ],
    'expense'=>[
      'Parts Purchase'=>['Electronics','Mechanical','Consumables','Accessories','Tools'],
      'Salaries Paid' =>['Employee Salary','Contractor','Labour'],
      'Transport'     =>['Fuel','Vehicle','Courier','Loading'],
      'Office Expenses'=>['Rent','Electricity','Internet','Stationery'],
      'Marketing'     =>['Ads','Banners','Gifts','Events'],
      'EMI / Loan'    =>['Business Loan','Vehicle Loan','Equipment Loan'],
      'Other Expense' =>['Miscellaneous','Fine','Donation'],
    ],
  ]);
}
if(!file_exists(F_TARGETS))   wj(F_TARGETS,[]);
if(!file_exists(F_TXNS))      wj(F_TXNS,[]);
if(!file_exists(F_AUDIT))     wj(F_AUDIT,[]);
if(!file_exists(F_LEDGER))    wj(F_LEDGER,[]);
if(!file_exists(F_INVENTORY)||count(rj(F_INVENTORY))<1){
  wj(F_INVENTORY,[
    ['id'=>uid(),'partNo'=>'PRN-001','name'=>'Toner Cartridge HP 85A','brand'=>'HP',    'category'=>'Consumables','unit'=>'Pcs', 'qty'=>10,'minQty'=>2,'buyPrice'=>1200,'sellPrice'=>1800,'location'=>'Rack A1','notes'=>'','ts'=>ts()],
    ['id'=>uid(),'partNo'=>'PRN-002','name'=>'Drum Unit Samsung MLT', 'brand'=>'Samsung','category'=>'Electronics', 'unit'=>'Pcs', 'qty'=>3, 'minQty'=>1,'buyPrice'=>2500,'sellPrice'=>3500,'location'=>'Rack A2','notes'=>'','ts'=>ts()],
    ['id'=>uid(),'partNo'=>'PRT-001','name'=>'A4 Paper JK 500 Sheets','brand'=>'JK',    'category'=>'Consumables','unit'=>'Ream','qty'=>25,'minQty'=>5,'buyPrice'=>220, 'sellPrice'=>280, 'location'=>'Shelf B1','notes'=>'','ts'=>ts()],
  ]);
}
if(!file_exists(F_BANKS)||count(rj(F_BANKS))<1){
  wj(F_BANKS,[
    ['id'=>uid(),'name'=>'HDFC Current Account','bank'=>'HDFC Bank','accountNo'=>'XXXX1234','ifsc'=>'HDFC0001234','branch'=>'Anna Salai','balance'=>50000,'openingBalance'=>50000,'type'=>'current','notes'=>'Main business account','ts'=>ts(),'transactions'=>[]],
    ['id'=>uid(),'name'=>'SBI Savings Account', 'bank'=>'State Bank of India','accountNo'=>'XXXX5678','ifsc'=>'SBIN0001234','branch'=>'T.Nagar','balance'=>25000,'openingBalance'=>25000,'type'=>'savings','notes'=>'Savings account','ts'=>ts(),'transactions'=>[]],
  ]);
}

/* ── ROUTER ───────────────────────────────────────── */
$action=isset($_GET['action'])?$_GET['action']:'';
$body=json_decode(file_get_contents('php://input'),true)??[];

switch($action){

  /* ── AUTH ─────────────────────────────────────── */
  case 'login':
    $uid=trim($body['id']??'');$pass=$body['pass']??'';
    $users=rj(F_USERS);$user=null;
    foreach($users as $u){if($u['id']===$uid&&$u['pass']===$pass){$user=$u;break;}}
    if(!$user) fail('Invalid credentials');
    $token=base64_encode($uid.':'.time().':'.md5($uid.$pass.date('Ymd')));
    $safe=$user; unset($safe['pass']); $safe['token']=$token;
    auditLog($uid,$user['name'],'LOGIN','Signed in');
    ok($safe,'Login successful');

  case 'verify_token':
    $uid=trim($body['id']??'');$token=$body['token']??'';
    if(!$uid||!$token) fail('No session');
    $users=rj(F_USERS);$user=null;
    foreach($users as $u){if($u['id']===$uid){$user=$u;break;}}
    if(!$user) fail('User not found');
    $decoded=base64_decode($token);
    if($decoded===false) fail('Invalid token format');
    $parts=explode(':',$decoded);
    if(count($parts)<3) fail('Invalid token');
    [$tUid,$tts,$hash]=$parts;
    if($tUid!==$uid) fail('Token mismatch');
    if(time()-intval($tts)>172800) fail('Session expired');
    $loginDate=date('Ymd',intval($tts));
    if($hash!==md5($uid.$user['pass'].$loginDate)) fail('Invalid token');
    $safe=$user; unset($safe['pass']); $safe['token']=$token;
    ok($safe,'Session valid');

  /* ── USERS ────────────────────────────────────── */
  case 'get_users':
    $u=array_map(function($u){unset($u['pass']);return $u;},rj(F_USERS));
    ok($u);

  case 'save_user':
    $users=rj(F_USERS);
    $uid=trim($body['id']??'');$name=trim($body['name']??'');
    $phone=trim($body['phone']??'');$pass=trim($body['pass']??'');
    $role=$body['role']??'employee';$dept=trim($body['dept']??'');$branch=$body['branch']??'';
    $editing=$body['editing']??false;
    $callerRole=$body['callerRole']??'employee';
    // Strip spaces from UID
    $uid=preg_replace('/\s+/','',$uid);
    if(!$uid||!$name) fail('User ID and Name are required');
    if(strlen($uid)<2) fail('User ID must be at least 2 characters');
    if(!$editing&&!$pass) fail('Password is required for new user');
    // Role hierarchy: only superadmin can set superadmin or edit superadmin accounts
    if($role==='superadmin'&&$callerRole!=='superadmin') fail('Only Super Admin can create Super Admin accounts');
    if($editing){
      $found=false;
      foreach($users as &$u){
        if($u['id']===$uid){
          // Protect superadmin from non-superadmin callers
          if($u['role']==='superadmin'&&$callerRole!=='superadmin') fail('Only Super Admin can edit Super Admin accounts');
          $u['name']=$name;$u['phone']=$phone;$u['role']=$role;$u['dept']=$dept;$u['branch']=$branch;
          if(isset($body['access'])) $u['access']=$body['access'];
          if($pass) $u['pass']=$pass;
          $found=true;break;
        }
      }
      if(!$found) fail('User not found');
    } else {
      foreach($users as $u){if($u['id']===$uid) fail('User ID "'.$uid.'" already exists — choose another');}
      $access=isset($body['access'])?$body['access']:['add'=>true,'transactions'=>true,'reports'=>true,'ledger'=>true,'banks'=>true,'inventory'=>true];
      $users[]=['id'=>$uid,'name'=>$name,'phone'=>$phone,'pass'=>$pass,'role'=>$role,'dept'=>$dept,'branch'=>$branch,'access'=>$access];
    }
    wj(F_USERS,$users);
    ok([],$editing?'User updated':'User added');

  case 'delete_user':
    $uid=$body['id']??'';$meId=$body['meId']??'';$callerRole=$body['callerRole']??'employee';
    if($uid===$meId) fail('Cannot delete yourself');
    // Find target user
    $targetUsers=rj(F_USERS);$targetUser=null;
    foreach($targetUsers as $u){if($u['id']===$uid){$targetUser=$u;break;}}
    if($targetUser&&$targetUser['role']==='superadmin'&&$callerRole!=='superadmin') fail('Only Super Admin can delete Super Admin accounts');
    wj(F_USERS,array_values(array_filter(rj(F_USERS),fn($u)=>$u['id']!==$uid)));
    ok([],'User deleted');

  /* ── TRANSACTIONS ─────────────────────────────── */
  case 'get_txns':
    $all=rj(F_TXNS);
    usort($all,fn($a,$b)=>strcmp($b['ts']??'',$a['ts']??''));
    $page=max(1,intval($_GET['page']??1));
    $limit=min(200,max(10,intval($_GET['limit']??100)));
    $fBranch=$_GET['branch']??'';$fType=$_GET['type']??'';
    $fFrom=$_GET['from']??'';$fTo=$_GET['to']??'';
    if($fBranch||$fType||$fFrom||$fTo){
      $all=array_values(array_filter($all,function($t)use($fBranch,$fType,$fFrom,$fTo){
        if($fBranch&&($t['branch']??'')!==$fBranch)return false;
        if($fType&&($t['type']??'')!==$fType)return false;
        if($fFrom&&($t['date']??'')<$fFrom)return false;
        if($fTo&&($t['date']??'')>$fTo)return false;
        return true;
      }));
    }
    $total=count($all);
    $pages=max(1,(int)ceil($total/$limit));
    $slice=array_slice($all,($page-1)*$limit,$limit);
    $slice=array_map(function($t){$t['hasAttachment']=!empty($t['attachment']);unset($t['attachment']);return $t;},$slice);
    ok(['txns'=>$slice,'total'=>$total,'page'=>$page,'pages'=>$pages,'limit'=>$limit]);

  case 'get_txn':
    $id=$_GET['id']??'';if(!$id)fail('ID required');
    $all=rj(F_TXNS);
    foreach($all as $t){if($t['id']===$id)ok($t);}
    fail('Transaction not found');

  case 'add_txn':
    $txns=rj(F_TXNS);
    $t=['id'=>uid(),'type'=>$body['type']??'income','amount'=>floatval($body['amount']??0),
        'date'=>$body['date']??date('Y-m-d'),'category'=>$body['category']??'','subcat'=>$body['subcat']??'',
        'description'=>$body['description']??'','empname'=>$body['empname']??'','phone'=>$body['phone']??'',
        'method'=>$body['method']??'Cash','bankId'=>$body['bankId']??'','ccBankId'=>$body['ccBankId']??'','branch'=>$body['branch']??'',
        'attachment'=>$body['attachment']??null,
        'addedBy'=>$body['addedBy']??'','addedByName'=>$body['addedByName']??'','ts'=>ts()];
    if($t['amount']<=0) fail('Invalid amount');
    if(!$t['category']) fail('Category required');
    if(!$t['description']) fail('Description required');
    if(!$t['empname']) fail('Customer name required');
    // CC txns must never carry a bankId — CC only writes to ccBankId
    if(($t['method']??'')==='Credit Card') $t['bankId']='';
    // Cash txns must never carry a bankId — cash writes to the cash account by type lookup
    if(($t['method']??'')==='Cash') $t['bankId']='';
    $txns[]=$t; wj(F_TXNS,$txns);
    $banks=rj(F_BANKS); $banksModified=false;
    $txnMethod=$t['method']??'Cash';
    // 1. Bank-method transactions (UPI / Transfer / Cheque / NEFT / Debit Card)
    $bankMethods=['Bank Transfer','Cheque','NEFT/RTGS','UPI','Debit Card'];
    if($t['bankId']&&in_array($txnMethod,$bankMethods)){
      foreach($banks as &$bk){
        if($bk['id']===$t['bankId']){
          $delta=$t['type']==='income'?$t['amount']:-$t['amount'];
          $bk['balance']=floatval($bk['balance']??0)+$delta;
          $bk['transactions'][]=['txnId'=>$t['id'],'type'=>$t['type'],'amount'=>$t['amount'],'date'=>$t['date'],'desc'=>$t['description'],'ts'=>ts()];
          $banksModified=true; break;
        }
      }
      unset($bk);
    }
    // 2. Credit Card — only touches ccBankId, never bankId
    if($t['ccBankId']&&$txnMethod==='Credit Card'){
      foreach($banks as &$bk){
        if($bk['id']===$t['ccBankId']){
          $delta=$t['type']==='expense'?-$t['amount']:$t['amount'];
          $bk['balance']=floatval($bk['balance']??0)+$delta;
          $bk['transactions'][]=['txnId'=>$t['id'],'type'=>$t['type']==='expense'?'cc_charge':'cc_payment','amount'=>$t['amount'],'date'=>$t['date'],'desc'=>$t['description'],'ts'=>ts()];
          $banksModified=true; break;
        }
      }
      unset($bk);
    }
    // 3. Cash method — record entry in Cash bank account transactions[] log only.
    // Balance is NOT updated here. get_banks recomputes cash balance from
    // openingBalance + transactions[] as the single source of truth.
    // Updating balance here AND recomputing there would double-count every entry.
    if($txnMethod==='Cash'){
      $cashBkId=null;
      foreach($banks as $bk){
        if(($bk['type']??'')==='cash'){$cashBkId=$bk['id'];break;}
      }
      if(!$cashBkId){
        foreach($banks as $bk){
          if(preg_match('/cash|petty/i',$bk['name']??'')){$cashBkId=$bk['id'];break;}
        }
      }
      if($cashBkId){
        foreach($banks as &$bk){
          if($bk['id']===$cashBkId){
            $bk['transactions'][]=['txnId'=>$t['id'],'type'=>$t['type'],'amount'=>$t['amount'],'date'=>$t['date'],'desc'=>$t['description'],'ts'=>ts()];
            $banksModified=true; break;
          }
        }
        unset($bk);
      }
    }
    if($banksModified) wj(F_BANKS,$banks);
    auditLog($t['addedBy'],$t['addedByName'],'ADD_ENTRY',$t['type'].' ₹'.$t['amount'].' — '.$t['description']);
    ok($t,'Entry saved');

  case 'edit_txn':
    $txns=rj(F_TXNS);$id=$body['id']??'';$found=false;
    $oldT=null;
    foreach($txns as &$t){
      if($t['id']===$id){
        $oldT=$t; // snapshot before edit for bank reversal
        foreach(['type','date','category','subcat','description','empname','phone','method','bankId','ccBankId','branch','editedBy','editedByName'] as $k){if(isset($body[$k]))$t[$k]=$body[$k];}
        if(isset($body['amount']))$t['amount']=floatval($body['amount']);
        if(!empty($body['attachment']))$t['attachment']=$body['attachment'];
        $t['editedAt']=ts();$found=true;break;
      }
    }
    if(!$found) fail('Not found');
    wj(F_TXNS,$txns);
    // ── Bank balance correction ──────────────────────────────────────────────
    // For non-cash bank accounts: reverse the OLD effect, apply the NEW effect via balance delta.
    // For Cash accounts: only update transactions[] — get_banks recomputes cash balance from
    //   openingBalance + transactions[], so we must NOT also touch balance here.
    $banks=rj(F_BANKS);$banksChanged=false;
    $oldAmt=floatval($oldT['amount']??0);
    $newAmt=floatval($body['amount']??$oldAmt);
    $oldType=$oldT['type']??'income';
    $newType=$body['type']??$oldType;
    $oldMethod=$oldT['method']??'Cash';
    $newMethod=$body['method']??$oldMethod;
    $editBankMethods=['Bank Transfer','Cheque','NEFT/RTGS','UPI','Debit Card'];
    // Find cash bank id (type=cash first, name-match fallback)
    $cashBkIdEdit=null;
    foreach($banks as $bk){ if(($bk['type']??'')==='cash'){$cashBkIdEdit=$bk['id'];break;} }
    if(!$cashBkIdEdit){ foreach($banks as $bk){ if(preg_match('/cash|petty/i',$bk['name']??'')){$cashBkIdEdit=$bk['id'];break;} } }
    // ── Cash method: update the transaction log entry, not the balance ──────
    // The old txnId entry in transactions[] already reflects the old amount/type.
    // We remove the old log entry and write a fresh one with updated values.
    if($oldMethod==='Cash'&&$cashBkIdEdit){
      foreach($banks as &$bk){
        if($bk['id']===$cashBkIdEdit){
          // Remove old log entry for this txnId
          $bk['transactions']=array_values(array_filter($bk['transactions']??[],fn($bt)=>($bt['txnId']??'')!==$id));
          // Write updated log entry (get_banks recompute will pick this up)
          $bk['transactions'][]=['txnId'=>$id,'type'=>$newType,'amount'=>$newAmt,'date'=>$body['date']??($oldT['date']??date('Y-m-d')),'desc'=>$body['description']??($oldT['description']??''),'ts'=>ts()];
          $banksChanged=true;break;
        }
      }
      unset($bk);
    } elseif($newMethod==='Cash'&&$oldMethod!=='Cash'&&$cashBkIdEdit){
      // Method switched TO cash — just add the log entry; old bank delta handled below
      foreach($banks as &$bk){
        if($bk['id']===$cashBkIdEdit){
          $bk['transactions'][]=['txnId'=>$id,'type'=>$newType,'amount'=>$newAmt,'date'=>$body['date']??date('Y-m-d'),'desc'=>$body['description']??'','ts'=>ts()];
          $banksChanged=true;break;
        }
      }
      unset($bk);
    }
    // ── Non-cash bank accounts: delta-based correction ──────────────────────
    // Only run when old OR new method is NOT Cash
    $oldNonCashBankId=($oldMethod!=='Cash'&&$oldMethod!=='Credit Card')?($oldT['bankId']??''):'';
    $rawNewBankId=isset($body['bankId'])?$body['bankId']:($oldT['bankId']??'');
    $newNonCashBankId=($newMethod!=='Cash'&&$newMethod!=='Credit Card'&&in_array($newMethod,$editBankMethods))?$rawNewBankId:'';
    // Reverse old non-cash bank entry
    if($oldNonCashBankId){
      foreach($banks as &$bk){
        if($bk['id']===$oldNonCashBankId){
          $bk['balance']=floatval($bk['balance']??0)-($oldType==='income'?$oldAmt:-$oldAmt);
          $bk['transactions'][]=['type'=>'edit_reversal','amount'=>$oldAmt,'date'=>date('Y-m-d'),'desc'=>'Reversal (edit): '.($oldT['description']??''),'ts'=>ts()];
          $banksChanged=true;break;
        }
      }
      unset($bk);
    }
    // Apply new non-cash bank entry
    if($newNonCashBankId){
      foreach($banks as &$bk){
        if($bk['id']===$newNonCashBankId){
          $bk['balance']=floatval($bk['balance']??0)+($newType==='income'?$newAmt:-$newAmt);
          $bk['transactions'][]=['type'=>'edit_apply','amount'=>$newAmt,'date'=>$body['date']??date('Y-m-d'),'desc'=>'Edit applied: '.($body['description']??''),'ts'=>ts()];
          $banksChanged=true;break;
        }
      }
      unset($bk);
    }
    // ── CC balance correction on edit ────────────────────────────────────────
    $oldCcId=$oldT['ccBankId']??'';
    $newCcId=$body['ccBankId']??$oldCcId;
    if($oldCcId&&$oldMethod==='Credit Card'){
      foreach($banks as &$bk){
        if($bk['id']===$oldCcId){
          $bk['balance']=floatval($bk['balance']??0)+($oldType==='expense'?$oldAmt:-$oldAmt);
          $banksChanged=true;break;
        }
      }
      unset($bk);
    }
    if($newCcId&&$newMethod==='Credit Card'){
      foreach($banks as &$bk){
        if($bk['id']===$newCcId){
          $bk['balance']=floatval($bk['balance']??0)-($newType==='expense'?$newAmt:-$newAmt);
          $banksChanged=true;break;
        }
      }
      unset($bk);
    }
    if($banksChanged) wj(F_BANKS,$banks);
    auditLog($body['editedBy']??'',$body['editedByName']??'','EDIT_ENTRY','Edited txn: '.($body['description']??$id));
    ok([],'Updated');

  case 'delete_txn':
    $delId=$body['id']??'';
    $allTxns=rj(F_TXNS);
    // Find the transaction before deleting so we can reverse its bank effect
    $delTxn=null;
    foreach($allTxns as $t){if($t['id']===$delId){$delTxn=$t;break;}}
    wj(F_TXNS,array_values(array_filter($allTxns,fn($t)=>$t['id']!==$delId)));
    // Reverse bank balance if this transaction had a bankId
    $banksNeedSave=false;
    $banks=rj(F_BANKS);
    if($delTxn&&!empty($delTxn['bankId'])){
      foreach($banks as &$bk){
        if($bk['id']===$delTxn['bankId']){
          $delta=($delTxn['type']==='income')?-floatval($delTxn['amount']):floatval($delTxn['amount']);
          $bk['balance']=floatval($bk['balance']??0)+$delta;
          $bk['transactions']=array_values(array_filter($bk['transactions']??[],function($bt)use($delTxn){
            return ($bt['txnId']??'')!==$delTxn['id'];
          }));
          $banksNeedSave=true;break;
        }
      }
      unset($bk);
    }
    // Reverse CC balance if this transaction was a Credit Card charge
    if($delTxn&&!empty($delTxn['ccBankId'])&&($delTxn['method']??'')==='Credit Card'){
      foreach($banks as &$bk){
        if($bk['id']===$delTxn['ccBankId']){
          $delta=$delTxn['type']==='expense'?floatval($delTxn['amount']):-floatval($delTxn['amount']);
          $bk['balance']=floatval($bk['balance']??0)+$delta;
          $bk['transactions']=array_values(array_filter($bk['transactions']??[],function($bt)use($delTxn){
            return ($bt['txnId']??'')!==$delTxn['id'];
          }));
          $banksNeedSave=true;break;
        }
      }
      unset($bk);
    }
    // Remove Cash bank account log entry for Cash-method transactions.
    // Do NOT adjust balance — get_banks recomputes cash balance from
    // openingBalance + transactions[], so removing the txnId entry here
    // is sufficient. Adjusting balance would double-count the reversal.
    if($delTxn&&($delTxn['method']??'')==='Cash'){
      $cashBkId=null;
      foreach($banks as $bk){ if(($bk['type']??'')==='cash'){$cashBkId=$bk['id'];break;} }
      if(!$cashBkId){ foreach($banks as $bk){ if(preg_match('/cash|petty/i',$bk['name']??'')){$cashBkId=$bk['id'];break;} } }
      if($cashBkId){
        foreach($banks as &$bk){
          if($bk['id']===$cashBkId){
            $bk['transactions']=array_values(array_filter($bk['transactions']??[],function($bt)use($delTxn){
              return ($bt['txnId']??'')!==$delTxn['id'];
            }));
            $banksNeedSave=true; break;
          }
        }
        unset($bk);
      }
    }
    if($banksNeedSave) wj(F_BANKS,$banks);
    ok([],'Deleted');

  /* ── CATEGORIES ───────────────────────────────── */
  case 'get_cats':  ok(rj(F_CATS));
  case 'save_cats': wj(F_CATS,$body['cats']??rj(F_CATS));ok([],'Saved');

  /* ── BRANCHES ─────────────────────────────────── */
  case 'get_branches': ok(rj(F_BRANCHES));

  case 'save_branch':
    $branches=rj(F_BRANCHES);
    $bid=strtoupper(preg_replace('/\s+/','',$body['code']??''));
    $editing=$body['editing']??false;
    $bd=['id'=>$bid,'name'=>$body['name']??'','code'=>$body['code']??'','city'=>$body['city']??'','state'=>$body['state']??'','manager'=>$body['manager']??'','phone'=>$body['phone']??'','address'=>$body['address']??'','requireAttachment'=>!empty($body['requireAttachment'])];
    if(!$bd['name']||!$bd['code']) fail('Branch name & code required');
    if($editing){
      $eId=$body['editId']??$bid;$found=false;
      foreach($branches as &$b){if($b['id']===$eId){$b=array_merge($b,$bd);$found=true;break;}}
      if(!$found) fail('Branch not found');
    } else {
      foreach($branches as $b){if($b['id']===$bid) fail('Branch code exists');}
      $branches[]=$bd;
    }
    wj(F_BRANCHES,$branches);ok([],'Branch saved');

  case 'delete_branch':
    wj(F_BRANCHES,array_values(array_filter(rj(F_BRANCHES),fn($b)=>$b['id']!==($body['id']??''))));
    ok([],'Deleted');

  /* ── TARGETS ──────────────────────────────────── */
  case 'get_targets': ok(rj(F_TARGETS));
  case 'save_targets':
    $t=rj(F_TARGETS);$t[$body['month']??date('Y-m')]=$body['data']??[];wj(F_TARGETS,$t);ok([],'Saved');

  /* ── AUDIT ────────────────────────────────────── */
  case 'get_audit': ok(rj(F_AUDIT));
  case 'add_audit':
    auditLog($body['user']??'?',$body['name']??'?',$body['action']??'',$body['detail']??'');
    ok([],'Logged');

  /* ── LEDGER (superadmin only) ─────────────────── */
  case 'get_ledger':
    // Allow get for superadmin, and also for ledger_payment calls from any role (Credit method)
    ok(rj(F_LEDGER));

  case 'add_ledger':
    if(($body['callerRole']??'')!=='superadmin') fail('Ledger access restricted to Super Admin');
    $ledger=rj(F_LEDGER);
    $e=['id'=>uid(),
        'entryType'=>trim($body['entryType']??'credit'),   // credit | debit
        'ledgerType'=>trim($body['ledgerType']??'customer'), // customer | employee | admin
        'customerName'=>trim($body['customerName']??''),
        'phone'=>trim($body['phone']??''),
        'address'=>trim($body['address']??''),
        'description'=>trim($body['description']??''),
        'amount'=>floatval($body['amount']??0),
        'openingBalance'=>floatval($body['openingBalance']??0),
        'paidAmount'=>floatval($body['paidAmount']??0),
        'date'=>$body['date']??date('Y-m-d'),
        'dueDate'=>$body['dueDate']??'',
        'status'=>'pending',
        'branch'=>$body['branch']??'',
        'linkedUserId'=>trim($body['linkedUserId']??''),
        'addedBy'=>$body['addedBy']??'',
        'addedByName'=>$body['addedByName']??'',
        'ts'=>ts(),'payments'=>[],'notes'=>trim($body['notes']??'')];
    if(!$e['customerName']) fail('Name required');
    if($e['amount']<=0) fail('Amount must be > 0');
    if($e['paidAmount']>=$e['amount']) $e['status']='paid';
    elseif($e['paidAmount']>0){$e['status']='partial';$e['payments'][]=['amount'=>$e['paidAmount'],'date'=>$e['date'],'note'=>'Initial settlement','by'=>$e['addedByName'],'ts'=>ts()];}
    $ledger[]=$e;wj(F_LEDGER,$ledger);
    auditLog($e['addedBy'],$e['addedByName'],'LEDGER_ADD','['.$e['entryType'].']['.$e['ledgerType'].'] '.$e['customerName'].' ₹'.$e['amount']);
    ok($e,'Ledger entry added');

  case 'ledger_payment':
    $ledger=rj(F_LEDGER);$id=$body['id']??'';$payAmt=floatval($body['payAmount']??0);$found=false;
    foreach($ledger as &$e){
      if($e['id']===$id){
        if($payAmt<=0) fail('Payment amount must be > 0');
        $e['paidAmount']=floatval($e['paidAmount']??0)+$payAmt;
        $e['payments'][]=['amount'=>$payAmt,'date'=>$body['payDate']??date('Y-m-d'),'note'=>trim($body['note']??''),'by'=>$body['by']??'','byName'=>$body['byName']??'','ts'=>ts()];
        if($e['paidAmount']>=$e['amount']) $e['status']='paid';
        elseif($e['paidAmount']>0) $e['status']='partial';
        $found=true;break;
      }
    }
    if(!$found) fail('Ledger entry not found');
    wj(F_LEDGER,$ledger);
    auditLog($body['by']??'',$body['byName']??'','LEDGER_PAYMENT','₹'.$payAmt.' — '.($body['custName']??''));
    ok([],'Payment recorded');

  case 'edit_ledger':
    if(($body['callerRole']??'')!=='superadmin') fail('Ledger access restricted to Super Admin');
    $ledger=rj(F_LEDGER);$id=$body['id']??'';$found=false;
    foreach($ledger as &$e){
      if($e['id']===$id){
        foreach(['customerName','phone','address','description','amount','openingBalance','notes','branch','dueDate','ledgerType','linkedUserId','entryType'] as $k){if(isset($body[$k]))$e[$k]=$body[$k];}
        if(isset($body['openingBalance']))$e['openingBalance']=floatval($body['openingBalance']);
        $e['amount']=floatval($e['amount']);$paid=$e['paidAmount']??0;
        if($paid>=$e['amount']) $e['status']='paid';
        elseif($paid>0) $e['status']='partial';
        else $e['status']='pending';
        $found=true;break;
      }
    }
    if(!$found) fail('Not found');
    wj(F_LEDGER,$ledger);ok([],'Updated');

  case 'delete_ledger':
    if(($body['callerRole']??'')!=='superadmin') fail('Ledger access restricted to Super Admin');
    wj(F_LEDGER,array_values(array_filter(rj(F_LEDGER),fn($e)=>$e['id']!==($body['id']??''))));
    ok([],'Deleted');

  /* ── INVENTORY ────────────────────────────────── */
  case 'get_inventory': ok(rj(F_INVENTORY));

  case 'add_part':
    $inv=rj(F_INVENTORY);
    $p=['id'=>uid(),'partNo'=>trim($body['partNo']??''),'name'=>trim($body['name']??''),
        'brand'=>trim($body['brand']??''),'category'=>trim($body['category']??''),
        'unit'=>trim($body['unit']??'Pcs'),'qty'=>intval($body['qty']??0),'minQty'=>intval($body['minQty']??1),
        'buyPrice'=>floatval($body['buyPrice']??0),'sellPrice'=>floatval($body['sellPrice']??0),
        'location'=>trim($body['location']??''),'notes'=>trim($body['notes']??''),
        'addedBy'=>$body['addedBy']??'','ts'=>ts()];
    if(!$p['name']) fail('Part name required');
    if($p['partNo']){foreach($inv as $x){if($x['partNo']===$p['partNo']) fail('Part No already exists');}}
    $inv[]=$p;wj(F_INVENTORY,$inv);
    auditLog($p['addedBy'],$body['addedByName']??'','INVENTORY_ADD',$p['name'].' ('.$p['qty'].' '.$p['unit'].')');
    ok($p,'Part added');

  case 'edit_part':
    $inv=rj(F_INVENTORY);$id=$body['id']??'';$found=false;
    foreach($inv as &$p){
      if($p['id']===$id){
        foreach(['partNo','name','brand','category','unit','minQty','buyPrice','sellPrice','location','notes'] as $k){if(isset($body[$k]))$p[$k]=$body[$k];}
        if(isset($body['qty']))$p['qty']=intval($body['qty']);
        $p['minQty']=intval($p['minQty']);$p['buyPrice']=floatval($p['buyPrice']);$p['sellPrice']=floatval($p['sellPrice']);
        $found=true;break;
      }
    }
    if(!$found) fail('Part not found');
    wj(F_INVENTORY,$inv);ok([],'Updated');

  case 'stock_adjust':
    $inv=rj(F_INVENTORY);$id=$body['id']??'';$delta=intval($body['delta']??0);$found=false;
    foreach($inv as &$p){
      if($p['id']===$id){$p['qty']=max(0,intval($p['qty'])+$delta);$found=true;break;}
    }
    if(!$found) fail('Part not found');
    wj(F_INVENTORY,$inv);
    auditLog($body['by']??'',$body['byName']??'','STOCK_ADJUST',($delta>0?'+':'').$delta.' '.($body['partName']??''));
    ok([],'Stock adjusted');

  case 'delete_part':
    wj(F_INVENTORY,array_values(array_filter(rj(F_INVENTORY),fn($p)=>$p['id']!==($body['id']??''))));
    ok([],'Deleted');

  /* ── BACKUP / RESTORE ── */
  case 'restore_collection':
    $col=$body['collection']??'';$data=$body['data']??[];
    $fileMap=['txns'=>F_TXNS,'ledger'=>F_LEDGER,'inventory'=>F_INVENTORY,'banks'=>F_BANKS,
              'branches'=>F_BRANCHES,'cats'=>F_CATS,'targets'=>F_TARGETS,'users'=>F_USERS,'audit'=>F_AUDIT];
    if(!isset($fileMap[$col])) fail('Unknown collection: '.$col);
    // For cats and targets the data is an object not array
    wj($fileMap[$col],$data);
    ok([],'Collection '.$col.' restored ('.count($data).' records)');

  /* ── BANK ACCOUNTS ────────────────────────────── */
  case 'get_banks':
    $banks_all=rj(F_BANKS);
    $txns_all=rj(F_TXNS);
    $banksChanged=false;
    // Build a quick map of live txn IDs for orphan-entry cleanup
    $liveTxnIds=array_flip(array_column($txns_all,'id'));
    foreach($banks_all as &$bk){
      $bkType=$bk['type']??'current';
      // ── CC accounts: recompute outstanding from live transactions ────────────
      if($bkType==='cc'){
        $ccId=$bk['id'];
        $charges=0;$payments=0;
        foreach($txns_all as $t){
          if(($t['ccBankId']??'')===$ccId&&($t['method']??'')==='Credit Card'){
            if(($t['type']??'')==='expense') $charges+=floatval($t['amount']??0);
            elseif(($t['type']??'')==='income') $payments+=floatval($t['amount']??0);
          }
        }
        $netOutstanding=max(0,round($charges-$payments,2));
        $bk['ccOutstanding']=$netOutstanding;
        $computedBal=-$netOutstanding;
        if(abs(floatval($bk['balance']??0)-$computedBal)>0.005){
          $bk['balance']=$computedBal;
          $banksChanged=true;
        }
      }
      // ── Cash accounts: recompute balance from openingBalance + transactions ──
      // This self-heals any drift caused by bugs, manual edits, or failed updates.
      elseif($bkType==='cash'||preg_match('/cash|petty/i',$bk['name']??'')){
        $opening=floatval($bk['openingBalance']??0);
        $running=$opening;
        foreach($bk['transactions']??[] as $bt){
          $btType=$bt['type']??'';
          $btAmt=floatval($bt['amount']??0);
          // Skip orphaned txn-linked entries (the parent txn was deleted)
          if(!empty($bt['txnId'])&&!isset($liveTxnIds[$bt['txnId']])) continue;
          // Skip internal bookkeeping entries (reversals)
          if($btType==='delete_reversal'||$btType==='edit_reversal'||$btType==='edit_apply') continue;
          if($btType==='income'||$btType==='credit'||$btType==='transfer_in')      $running+=$btAmt;
          elseif($btType==='expense'||$btType==='debit'||$btType==='transfer_out') $running-=$btAmt;
        }
        $computed=round($running,2);
        if(abs(floatval($bk['balance']??0)-$computed)>0.005){
          $bk['balance']=$computed;
          $banksChanged=true;
        }
      }
    }
    unset($bk);
    if($banksChanged) wj(F_BANKS,$banks_all);
    ok($banks_all);

  case 'save_bank':
    $banks=rj(F_BANKS);
    $editing=$body['editing']??false;
    $bid=$body['id']??uid();
    $bd=['id'=>$bid,'name'=>trim($body['name']??''),'bank'=>trim($body['bank']??''),
         'accountNo'=>trim($body['accountNo']??''),'ifsc'=>trim($body['ifsc']??''),
         'branch'=>trim($body['branch']??''),'type'=>$body['type']??'current',
         'balance'=>floatval($body['balance']??0),'openingBalance'=>floatval($body['openingBalance']??0),
         'notes'=>trim($body['notes']??''),'ts'=>ts()];
    if(!$bd['name']||!$bd['bank']) fail('Account name & bank name required');
    if($editing){
      $found=false;
      foreach($banks as &$bk){
        if($bk['id']===$bid){
          // On edit: use submitted balance (admin can correct it), preserve transactions
          $bd['transactions']=$bk['transactions']??[];
          $bk=array_merge($bk,$bd);
          $found=true;break;
        }
      }
      if(!$found) fail('Account not found');
    } else {
      $bd['transactions']=[];$banks[]=$bd;
    }
    wj(F_BANKS,$banks);ok([],$editing?'Account updated':'Account added');

  case 'bank_transfer':
    $banks=rj(F_BANKS);
    $fromId=$body['fromId']??'';$toId=$body['toId']??'';
    $amount=floatval($body['amount']??0);
    $note=trim($body['note']??'Transfer');
    $date=$body['date']??date('Y-m-d');
    if($amount<=0) fail('Amount must be > 0');
    if($fromId===$toId) fail('From and To accounts must be different');
    // Validate both accounts exist first
    $fromAcc=null;$toAcc=null;
    foreach($banks as $bk){
      if($bk['id']===$fromId) $fromAcc=$bk;
      if($bk['id']===$toId)   $toAcc=$bk;
    }
    if(!$fromAcc) fail('Source account not found');
    if(!$toAcc)   fail('Destination account not found');
    if(floatval($fromAcc['balance']??0)<$amount) fail('Insufficient balance in source account');
    // Apply transfer to both accounts
    foreach($banks as &$bk){
      if($bk['id']===$fromId){
        $bk['balance']=floatval($bk['balance']??0)-$amount;
        $bk['transactions'][]=['type'=>'transfer_out','amount'=>$amount,'date'=>$date,'desc'=>'To: '.($toAcc['name']??'').' — '.$note,'ts'=>ts()];
      }
      if($bk['id']===$toId){
        $bk['balance']=floatval($bk['balance']??0)+$amount;
        $bk['transactions'][]=['type'=>'transfer_in','amount'=>$amount,'date'=>$date,'desc'=>'From: '.($fromAcc['name']??'').' — '.$note,'ts'=>ts()];
      }
    }
    unset($bk);
    wj(F_BANKS,$banks);
    auditLog($body['by']??'',$body['byName']??'','BANK_TRANSFER','₹'.$amount.' from '.($fromAcc['name']??$fromId).' → '.($toAcc['name']??$toId).' — '.$note);
    ok([],'Transfer done');

  case 'bank_manual_entry':
    $banks=rj(F_BANKS);$id=$body['id']??'';$found=false;
    $type=$body['type']??'credit'; // credit | debit
    $amount=floatval($body['amount']??0);$note=trim($body['note']??'');
    if($amount<=0) fail('Amount must be > 0');
    foreach($banks as &$bk){
      if($bk['id']===$id){
        $bk['balance']+=$type==='credit'?$amount:-$amount;
        $bk['transactions'][]=['type'=>$type,'amount'=>$amount,'date'=>$body['date']??date('Y-m-d'),'desc'=>$note,'ts'=>ts()];
        $found=true;break;
      }
    }
    if(!$found) fail('Account not found');
    wj(F_BANKS,$banks);ok([],'Entry recorded');

  case 'delete_bank':
    wj(F_BANKS,array_values(array_filter(rj(F_BANKS),fn($b)=>$b['id']!==($body['id']??''))));
    ok([],'Deleted');

  /* ── DELETE INDIVIDUAL BANK TRANSACTION ENTRY ────────────── */
  case 'delete_bank_txn':
    // Removes a specific entry from bank.transactions[] by timestamp.
    // For transfer_out/transfer_in pairs, also removes the mirror entry on the paired account.
    $bkId=$body['bankId']??'';
    $entTs=$body['ts']??'';
    $entType=$body['entryType']??'';
    $entAmt=floatval($body['amount']??0);
    $entDesc=$body['desc']??'';
    if(!$bkId||!$entTs) fail('bankId and ts required');
    $banks=rj(F_BANKS);
    // Step 1: Remove entry from the specified bank + reverse its balance
    $found=false;
    foreach($banks as &$bk){
      if($bk['id']===$bkId){
        $before=count($bk['transactions']??[]);
        $bk['transactions']=array_values(array_filter($bk['transactions']??[],function($bt)use($entTs){
          return ($bt['ts']??'')!==$entTs;
        }));
        $after=count($bk['transactions']);
        if($before>$after&&$entAmt>0){
          if($entType==='transfer_out')      $bk['balance']=floatval($bk['balance']??0)+$entAmt;
          elseif($entType==='transfer_in')   $bk['balance']=floatval($bk['balance']??0)-$entAmt;
          elseif($entType==='credit')        $bk['balance']=floatval($bk['balance']??0)-$entAmt;
          elseif($entType==='debit')         $bk['balance']=floatval($bk['balance']??0)+$entAmt;
        }
        $found=true;break;
      }
    }
    unset($bk);
    if(!$found) fail('Bank account not found');
    // Step 2: For transfer pairs, find and remove the mirror entry on the other account
    // Mirror entry has the same amount and was created at the same timestamp (same bank_transfer call)
    if($entType==='transfer_out'||$entType==='transfer_in'){
      $mirrorType=($entType==='transfer_out')?'transfer_in':'transfer_out';
      foreach($banks as &$bk2){
        if($bk2['id']===$bkId) continue; // skip the same account
        $before2=count($bk2['transactions']??[]);
        $bk2['transactions']=array_values(array_filter($bk2['transactions']??[],function($bt)use($mirrorType,$entAmt,$entTs){
          // Match by type + amount + same-second timestamp (transfers happen at same ts)
          if(($bt['type']??'')!==$mirrorType) return true;
          if(floatval($bt['amount']??0)!==$entAmt) return true;
          // Allow 2-second tolerance on timestamps
          $diff=abs(strtotime($bt['ts']??'0')-strtotime($entTs));
          return $diff>2;
        }));
        $after2=count($bk2['transactions']);
        if($before2>$after2&&$entAmt>0){
          if($mirrorType==='transfer_in')    $bk2['balance']=floatval($bk2['balance']??0)-$entAmt;
          elseif($mirrorType==='transfer_out') $bk2['balance']=floatval($bk2['balance']??0)+$entAmt;
        }
      }
      unset($bk2);
    }
    wj(F_BANKS,$banks);
    auditLog($body['by']??'',$body['byName']??'','DELETE_BANK_TXN','Removed entry from '.$bkId.': '.$entDesc);
    ok([],'Bank entry removed');

  default:
    fail('Unknown action: '.htmlspecialchars($action));
}
?>
