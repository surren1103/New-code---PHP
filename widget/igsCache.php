<?PHP 
error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING); 
class igsCache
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

	public function setKey($person_id, $ref_date, $a_data, $m_data, $key_id)
	{ 
	    return 0;
		$json_a_data=json_encode($a_data); 
		$json_a_data=addslashes($json_a_data);
      
		$json_m_data=json_encode($m_data); 
		$json_m_data=addslashes($json_m_data);
     
		if($key_id && is_numeric($key_id))
		{
		    mysqli_query($GLOBALS["__CIS_MYSQLI"], "UPDATE igsCache SET
		    student_id='".$person_id."',
    		ref_date='".$ref_date."',
    		a_data='".$json_a_data."', 
    		m_data='".$json_m_data."',
    		updated_dt= '".$this->a_user_dt."',
    		updated_ip= '".$this->a_user_ip."',
    		updated_by= '".$this->a_username."'
    		where id='".$key_id."'");   
		}
		else
		{
    		mysqli_query($GLOBALS["__CIS_MYSQLI"], "INSERT INTO igsCache( student_id, ref_date, a_data, m_data, updated_dt, updated_ip, updated_by) VALUES ('$person_id', '$ref_date', '$json_a_data', '$json_m_data', '$this->a_user_dt', '$this->a_user_ip', '$this->a_username')"); 
		} 
	}

	public function getkey($person_id, $ref_date)
	{  
	    
	    return '';
		$sql_section=mysqli_query($GLOBALS["__CIS_MYSQLI"], 'SELECT * FROM  igsCache WHERE student_id="'.$person_id.'" AND ref_date="'.$ref_date.'"   AND del=1');
		$row_section=mysqli_fetch_assoc($sql_section);
		$data_id=$row_section['id'];
		$a_data=$row_section['a_data']; 
		$m_data=$row_section['m_data']; 
		$json_a_data=json_decode($a_data, true); 
		$json_m_data=json_decode($m_data, true); 
		return array($data_id,$json_a_data,$json_m_data);
	}

	public function deletekey($person_id, $ref_date, $key)
	{ 
		mysqli_query($GLOBALS["__CIS_MYSQLI"], 'UPDATE igsCache SET 
		del="0",
		updated_dt= "'.$this->a_user_dt.'",
		updated_ip= "'.$this->a_user_ip.'",
		updated_by= "'.$this->a_username.'"
		where student_id="'.$person_id.'" AND ref_date="'.$ref_date.'"'); 
	} 
}
