<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING ^ E_DEPRECATED);
$host="localhost"; // Host name
$username_db="apdchedu_webapp"; // Mysql username
$password_db="1#!zhHo[T%4b"; // Mysql password
$db_name="apdchedu_webapp"; // Database name

//Connect to server and select database.
mysqli_connect("$host", "$username_db", "$password_db")or die("cannot connect to server");
mysqli_select_db("$db_name")or die("cannot select DB");

$json_array=array();


$query_news="SELECT title, a_date, description  FROM web_announcement where  del=1  AND web_view=1 AND from_date<='".date('Y-m-d')."' AND to_date>='".date('Y-m-d')."'  ORDER BY a_date DESC LIMIT 0,3";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_news);
while(($news_rows=mysqli_fetch_array($result))!=false)
{
$news_title=$news_rows['title'];
$n_date=$news_rows['a_date'];
$n_description=$news_rows['description'];

$json_array['announcement'][]=array(
			'title' => htmlentities($news_title, ENT_QUOTES),
			'start' => date('Y-m-d',strtotime($n_date)),
			'content' => $n_description
);
}

$e_type_list=array();
$sql_type=mysqli_query($GLOBALS["__CIS_MYSQLI"],"SELECT id, title FROM `web_event_type` WHERE del=1 ");
while(($type_rows=mysqli_fetch_array($sql_type))!=false)
{
	$e_type_list[$type_rows[0]]=$type_rows[1];
}


$query_news="SELECT title, from_date, to_date, description, event_type, venue FROM  web_events where  del=1  AND web_view=1   ORDER BY from_date DESC LIMIT 0,3";
$result=mysqli_query($GLOBALS["__CIS_MYSQLI"],$query_news);
while(($news_rows=mysqli_fetch_array($result))!=false)
{
$news_title=$news_rows['title'];
$e_from_date=$news_rows['from_date'];
$e_to_date=$news_rows['to_date'];
$n_description=$news_rows['description'];
$n_event_type=$news_rows['event_type'];
$n_venue=$news_rows['venue'];
$p_date='';
if(date('d-m-Y',strtotime($e_from_date))==date('d-m-Y',strtotime($e_to_date)))
{
$p_date=date('d-m-Y',strtotime($e_from_date));
}
else
{
$e_from_date=date('d-m-Y ',strtotime($e_from_date));
$e_to_date=date('d-m-Y ',strtotime($e_to_date));
$p_date=$e_from_date.' - '.$e_to_date;
}
$json_array['events'][]=array(
			'title' => $news_title,
			'start' => $p_date,
			'type' => $e_type_list[$n_event_type],
			'venue' => $n_venue,
			'content' => $n_description
);
}


echo json_encode($json_array);

?>
