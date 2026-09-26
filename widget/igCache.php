<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING); 
class igCache
{
	public $a_user_dt="";
	public $a_user_ip="";
	public $a_username="";
	public function __construct()
    {
	 $this->a_user_dt=date("Y-m-d H:i:s");
	 $this->a_user_ip=$_SERVER['REMOTE_ADDR'];
	 $this->a_username=$_SESSION['empusername_login'];       
    }

	public function setKey($person_id, $ref_date, $key, $data, $key_id)
	{ 
		$json_data=json_encode($data); 
		$json_data=addslashes($json_data);
		if($key_id && is_numeric($key_id))
		{
		  mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE igCache SET
		    staff_id='".$person_id."',
    		ref_date='".$ref_date."',
    		cache_id='".$key."', 
    		cache_data='".$json_data."',
    		updated_dt= '".$this->a_user_dt."',
    		updated_ip= '".$this->a_user_ip."',
    		updated_by= '".$this->a_username."'
    		where id='".$key_id."'");   
		}
		else
		{
		mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO igCache( staff_id, ref_date, cache_id, cache_data, updated_dt, updated_ip, updated_by) VALUES ('$person_id', '$ref_date', '$key', '$json_data', '$this->a_user_dt', '$this->a_user_ip', '$this->a_username')"); 
		} 
	}

	public function getkey($person_id, $ref_date, $key)
	{  
		$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  igCache WHERE staff_id="'.$person_id.'" AND ref_date="'.$ref_date.'" AND cache_id="'.$key.'" AND del=1');
		$row_section=mysqli_fetch_assoc($sql_section);
		$data_id=$row_section['id'];
		$data=$row_section['cache_data'];
		$json_data=stripslashes($json_data);
		$json_data=json_decode($data, true); 
		return array($data_id,$json_data);
	}

	public function deletekey($person_id, $ref_date, $key)
	{ 
		mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE igCache SET 
		del="0",
		updated_dt= "'.$this->a_user_dt.'",
		updated_ip= "'.$this->a_user_ip.'",
		updated_by= "'.$this->a_username.'"
		where staff_id="'.$person_id.'" AND ref_date="'.$ref_date.'" AND cache_id="'.$key.'"'); 
	} 
}
