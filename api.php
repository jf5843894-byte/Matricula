<?php
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=require __DIR__.'/config.php';$srv=gethostname();$K=hash('sha256','upc-v2|'.$c['pass']);
function out($d,$s=200){global $srv;http_response_code($s);echo json_encode($d+['servidor'=>$srv]);exit;}
function b64($x){return rtrim(strtr(base64_encode($x),'+/','-_'),'=');}
function tok($p){global $K;$b=b64(json_encode($p));return $b.'.'.hash_hmac('sha256',$b,$K);}
function yo(){global $K;$x=explode('.',$_COOKIE['upc']??'');if(count($x)!==2||!hash_equals(hash_hmac('sha256',$x[0],$K),$x[1]))return null;
 $p=json_decode(base64_decode(strtr($x[0],'-_','+/')),true);return($p&&$p['e']>time())?$p:null;}
function rows($r){return $r->fetch_all(MYSQLI_ASSOC);}
try{
$a=$_GET['a']??'';$d=json_decode(file_get_contents('php://input'),true)?:[];
if($a==='login'){
 $r=($d['rol']??'')==='admin'?'admin':'alumno';
 $ca='';$ci=0;if($r==='admin'){$k='ADMIN';$n='Administrador UPC';}
 else{$k=trim($d['codigo']??'');$n=trim($d['nombre']??'');
  if(!preg_match('/^U[A-Za-z0-9]{9}$/',$k))out(['ok'=>false,'mensaje'=>'El código debe tener 10 caracteres y empezar con U (ej. U202610123)'],400);
  if(strlen($n)<3||strlen($n)>100)out(['ok'=>false,'mensaje'=>'Ingresa tus nombres y apellidos'],400);
  $ca=$d['carrera']??'';$ci=(int)($d['ciclo']??0);if(!in_array($ca,['ISI','ISW'],true)||$ci<1||$ci>6)out(['ok'=>false,'mensaje'=>'Selecciona tu carrera y ciclo'],400);}
 $e=time()+7200;setcookie('upc',tok(['c'=>$k,'n'=>$n,'r'=>$r,'ca'=>$ca,'ci'=>$ci,'e'=>$e]),['expires'=>$e,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
 out(['ok'=>true,'codigo'=>$k,'nombre'=>$n,'rol'=>$r,'ca'=>$ca,'ci'=>$ci]);}
if($a==='logout'){setcookie('upc','',['expires'=>1,'path'=>'/']);out(['ok'=>true]);}
$me=yo();if(!$me)out(['ok'=>false,'mensaje'=>'Sesión no válida'],401);
if($a==='yo')out(['ok'=>true,'codigo'=>$me['c'],'nombre'=>$me['n'],'rol'=>$me['r'],'ca'=>$me['ca']??'','ci'=>$me['ci']??0]);
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db']);$db->set_charset('utf8mb4');
if($a==='cursos'){$st=$db->prepare("SELECT seccion_id FROM inscritos WHERE codigo=?");$st->bind_param('s',$me['c']);$st->execute();$mias=array_column(rows($st->get_result()),'seccion_id');
 $st=$db->prepare("SELECT id,curso,nombre,creditos,seccion,docente,dia,ini,fin,vacantes,carrera,ciclo FROM oferta WHERE carrera=? ORDER BY id");$st->bind_param('s',$me['ca']);$st->execute();
 out(['secciones'=>rows($st->get_result()),'mias'=>$mias]);}
if($a==='matricular'){
 if($me['r']!=='alumno')out(['ok'=>false,'mensaje'=>'Solo los estudiantes pueden matricularse'],403);
 $ids=array_values(array_unique(array_map('intval',(array)($d['ids']??[]))));
 if(!$ids||count($ids)>8)out(['ok'=>false,'mensaje'=>'Selecciona al menos un curso'],400);
 $db->begin_transaction();
 $st=$db->prepare("SELECT 1 FROM inscritos WHERE codigo=? LIMIT 1");$st->bind_param('s',$me['c']);$st->execute();
 if($st->get_result()->num_rows)throw new Exception('Ya tienes una matrícula registrada',409);
 $R=rows($db->query("SELECT * FROM oferta WHERE id IN(".implode(',',$ids).") ORDER BY id FOR UPDATE"));
 if(count($R)!==count($ids))throw new Exception('Sección inexistente',400);
 foreach($R as $s)if($s['carrera']!==$me['ca'])throw new Exception('Una sección es de otra carrera',409);
 $cr=0;
 foreach($R as $i=>$s){$cr+=$s['creditos'];
  if($s['vacantes']<=0)throw new Exception("Sin vacantes en {$s['nombre']} (sec. {$s['seccion']})",409);
  foreach($R as $j=>$t)if($j>$i){
   if($s['curso']===$t['curso'])throw new Exception("Elegiste dos secciones de {$s['nombre']}",409);
   if($s['dia']==$t['dia']&&$s['ini']<$t['fin']&&$t['ini']<$s['fin'])throw new Exception("Cruce de horario: {$s['nombre']} y {$t['nombre']}",409);}}
 if($cr>22)throw new Exception('Superas el máximo de 22 créditos',409);
 $ins=$db->prepare("INSERT INTO inscritos(codigo,nombre,seccion_id,curso,servidor,carrera,ciclo) VALUES(?,?,?,?,?,?,?)");$upd=$db->prepare("UPDATE oferta SET vacantes=vacantes-1 WHERE id=?");
 foreach($R as $s){$ins->bind_param('ssisssi',$me['c'],$me['n'],$s['id'],$s['curso'],$srv,$me['ca'],$me['ci']);$ins->execute();$upd->bind_param('i',$s['id']);$upd->execute();}
 $db->commit();out(['ok'=>true,'mensaje'=>'Matrícula registrada']);}
if($me['r']!=='admin')out(['ok'=>false,'mensaje'=>'Acceso solo para administradores'],403);
if($a==='resumen'){$t=$db->query("SELECT COUNT(DISTINCT codigo) a,COUNT(*) n FROM inscritos")->fetch_assoc();$v=$db->query("SELECT SUM(cupo) c,SUM(vacantes) l FROM oferta")->fetch_assoc();
 out(['alumnos'=>(int)$t['a'],'inscripciones'=>(int)$t['n'],'cupo'=>(int)$v['c'],'libres'=>(int)$v['l'],
  'servidores'=>rows($db->query("SELECT servidor,COUNT(*) n FROM inscritos GROUP BY servidor ORDER BY n DESC")),
  'minuto'=>rows($db->query("SELECT DATE_FORMAT(fecha,'%H:%i') m,COUNT(*) n FROM inscritos WHERE fecha>NOW()-INTERVAL 15 MINUTE GROUP BY m ORDER BY m")),
  'ocupacion'=>rows($db->query("SELECT id,curso,nombre,seccion,dia,ini,fin,cupo,vacantes,carrera,ciclo FROM oferta ORDER BY id"))]);}
if($a==='inscritos'){$ca=$_GET['carrera']??'';$ci=(int)($_GET['ciclo']??0);$q='%'.($_GET['q']??'').'%';
 $st=$db->prepare("SELECT i.codigo,i.nombre,i.carrera,i.ciclo,o.nombre cursoNombre,o.seccion,i.servidor,i.fecha FROM inscritos i JOIN oferta o ON o.id=i.seccion_id WHERE (?='' OR i.carrera=?) AND (?=0 OR i.ciclo=?) AND (i.codigo LIKE ? OR i.nombre LIKE ?) ORDER BY i.id DESC LIMIT 300");
 $st->bind_param('ssiiss',$ca,$ca,$ci,$ci,$q,$q);$st->execute();out(['filas'=>rows($st->get_result())]);}
if($a==='admin_anular'){$k=trim($d['codigo']??'');
 if(!preg_match('/^[A-Za-z0-9]{6,12}$/',$k))out(['ok'=>false,'mensaje'=>'Código inválido'],400);
 $db->begin_transaction();$st=$db->prepare("SELECT seccion_id FROM inscritos WHERE codigo=? FOR UPDATE");$st->bind_param('s',$k);$st->execute();
 $ids=array_map('intval',array_column(rows($st->get_result()),'seccion_id'));sort($ids);
 if(!$ids){$db->rollback();out(['ok'=>false,'mensaje'=>'El alumno no tiene matrícula'],404);}
 $up=$db->prepare("UPDATE oferta SET vacantes=vacantes+1 WHERE id=?");foreach($ids as $x){$up->bind_param('i',$x);$up->execute();}
 $de=$db->prepare("DELETE FROM inscritos WHERE codigo=?");$de->bind_param('s',$k);$de->execute();$db->commit();
 out(['ok'=>true,'mensaje'=>'Matrícula anulada y vacantes devueltas']);}
if($a==='admin_vacantes'){$id=(int)($d['id']??0);$v=(int)($d['vacantes']??-1);
 if($id<1||$v<0||$v>500)out(['ok'=>false,'mensaje'=>'Vacantes inválidas (0 a 500)'],400);
 $st=$db->prepare("UPDATE oferta SET vacantes=?,cupo=GREATEST(cupo,?) WHERE id=?");$st->bind_param('iii',$v,$v,$id);$st->execute();
 out(['ok'=>true,'mensaje'=>'Vacantes actualizadas']);}
out(['mensaje'=>'Acción no válida'],400);
}catch(Throwable $e){
 if(isset($db))try{$db->rollback();}catch(Throwable $x){}
 $k=(int)$e->getCode();
 if($k===1062)out(['ok'=>false,'mensaje'=>'Ya tienes una matrícula registrada'],409);
 if($k===400||$k===409)out(['ok'=>false,'mensaje'=>$e->getMessage()],$k);
 error_log($e->getMessage());out(['ok'=>false,'mensaje'=>'Error del servidor, intenta de nuevo'],500);
}
