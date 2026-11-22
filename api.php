<?php
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$c=require __DIR__.'/config.php';$srv=gethostname();
function out($d,$s=200){global $srv;http_response_code($s);echo json_encode($d+['servidor'=>$srv]);exit;}
try{
$db=new mysqli($c['host'],$c['user'],$c['pass'],$c['db']);$db->set_charset('utf8mb4');
$db->query("CREATE TABLE IF NOT EXISTS secciones(id INT AUTO_INCREMENT PRIMARY KEY,curso VARCHAR(10),nombre VARCHAR(80),creditos TINYINT,seccion VARCHAR(4),docente VARCHAR(40),dia TINYINT,ini TINYINT,fin TINYINT,vacantes INT)");
$db->query("CREATE TABLE IF NOT EXISTS inscripciones(id INT AUTO_INCREMENT PRIMARY KEY,codigo VARCHAR(12),nombre VARCHAR(100),seccion_id INT,curso VARCHAR(10),servidor VARCHAR(40),fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY alu_curso(codigo,curso))");
if($db->query("SELECT COUNT(*) n FROM secciones")->fetch_assoc()['n']==0){
 $seed=[['MA101','Matemática Básica',3,'1','Dr. R. Castillo',1,8,10,40],['MA101','Matemática Básica',3,'2','Mg. L. Prado',2,14,16,35],
 ['MA102','Cálculo 1',4,'1','Dra. M. Torres',1,10,12,40],['MA102','Cálculo 1',4,'2','Dr. J. Ríos',3,8,10,30],['MA102','Cálculo 1',4,'3','Mg. P. Vega',5,14,16,30],
 ['MA103','Cálculo 2',4,'1','Dr. A. Salas',2,8,10,35],['MA103','Cálculo 2',4,'2','Mg. C. Leiva',4,10,12,30],
 ['FI201','Física II',4,'1','Dr. H. Mora',1,10,12,35],['FI201','Física II',4,'2','Dra. E. Nava',3,14,16,3],
 ['MA104','Matemática Computacional',4,'1','Mg. D. Ponce',2,10,12,40],['MA104','Matemática Computacional',4,'2','Dr. F. Luna',4,8,10,30],
 ['1ASI0758','Arquitectura de Computadoras y SO',4,'1','Ing. M. Vega',1,14,16,35],['1ASI0758','Arquitectura de Computadoras y SO',4,'2','Mg. S. Quispe',3,10,12,35],['1ASI0758','Arquitectura de Computadoras y SO',4,'3','Ing. T. Rojas',5,8,10,0],
 ['UX301','HCI for UX Design',3,'1','Mg. A. Núñez',2,14,16,30],['UX301','HCI for UX Design',3,'2','Mg. J. Paz',4,14,16,30],
 ['IS302','Ingeniería de Requisitos',3,'1','Ing. L. Paredes',3,8,10,35],['IS302','Ingeniería de Requisitos',3,'2','Mg. R. Díaz',5,10,12,35]];
 $st=$db->prepare("INSERT INTO secciones(curso,nombre,creditos,seccion,docente,dia,ini,fin,vacantes) VALUES(?,?,?,?,?,?,?,?,?)");
 foreach($seed as $r){[$a,$b,$c2,$d,$e,$f,$g,$h,$i]=$r;$st->bind_param('ssissiiii',$a,$b,$c2,$d,$e,$f,$g,$h,$i);$st->execute();}
}
$a=$_GET['a']??'';
if($a==='cursos')out(['secciones'=>$db->query("SELECT * FROM secciones ORDER BY id")->fetch_all(MYSQLI_ASSOC)]);
if($a==='mis'){$k=$_GET['codigo']??'';$st=$db->prepare("SELECT seccion_id FROM inscripciones WHERE codigo=?");$st->bind_param('s',$k);$st->execute();
 out(['ids'=>array_column($st->get_result()->fetch_all(MYSQLI_ASSOC),'seccion_id')]);}
if($a==='matricular'&&$_SERVER['REQUEST_METHOD']==='POST'){
 $d=json_decode(file_get_contents('php://input'),true);
 $cod=trim($d['codigo']??'');$nom=trim($d['nombre']??'');$ids=array_values(array_unique(array_map('intval',(array)($d['ids']??[]))));
 if(!preg_match('/^[A-Za-z0-9]{6,12}$/',$cod)||$nom===''||strlen($nom)>150||!$ids||count($ids)>8)out(['ok'=>false,'mensaje'=>'Datos inválidos'],400);
 $db->begin_transaction();
 $st=$db->prepare("SELECT 1 FROM inscripciones WHERE codigo=? LIMIT 1");$st->bind_param('s',$cod);$st->execute();
 if($st->get_result()->num_rows)throw new Exception('Ya tienes una matrícula registrada',409);
 $R=$db->query("SELECT * FROM secciones WHERE id IN(".implode(',',$ids).") ORDER BY id FOR UPDATE")->fetch_all(MYSQLI_ASSOC);
 if(count($R)!==count($ids))throw new Exception('Sección inexistente',400);
 $cr=0;
 foreach($R as $i=>$s){
  $cr+=$s['creditos'];
  if($s['vacantes']<=0)throw new Exception("Sin vacantes en {$s['nombre']} (sec. {$s['seccion']})",409);
  foreach($R as $j=>$t)if($j>$i){
   if($s['curso']===$t['curso'])throw new Exception("Elegiste dos secciones de {$s['nombre']}",409);
   if($s['dia']==$t['dia']&&$s['ini']<$t['fin']&&$t['ini']<$s['fin'])throw new Exception("Cruce de horario: {$s['nombre']} y {$t['nombre']}",409);
  }}
 if($cr>22)throw new Exception('Superas el máximo de 22 créditos',409);
 $ins=$db->prepare("INSERT INTO inscripciones(codigo,nombre,seccion_id,curso,servidor) VALUES(?,?,?,?,?)");
 $upd=$db->prepare("UPDATE secciones SET vacantes=vacantes-1 WHERE id=?");
 foreach($R as $s){$ins->bind_param('ssiss',$cod,$nom,$s['id'],$s['curso'],$srv);$ins->execute();$upd->bind_param('i',$s['id']);$upd->execute();}
 $db->commit();out(['ok'=>true,'mensaje'=>'Matrícula registrada']);
}
out(['mensaje'=>'Acción no válida'],400);
}catch(Throwable $e){
 if(isset($db))try{$db->rollback();}catch(Throwable $x){}
 $k=(int)$e->getCode();
 if($k===1062)out(['ok'=>false,'mensaje'=>'Ya tienes una matrícula registrada'],409);
 if($k===400||$k===409)out(['ok'=>false,'mensaje'=>$e->getMessage()],$k);
 error_log($e->getMessage());out(['ok'=>false,'mensaje'=>'Error del servidor, intenta de nuevo'],500);
}
