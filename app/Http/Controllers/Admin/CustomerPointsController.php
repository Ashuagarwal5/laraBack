<?php
namespace App\Http\Controllers\Admin;
use Illuminate\Http\Request;
use App\Logs;
use App\CustomerRewards;
use App\CustomerPoints;
use App\User;
use Redirect;
use Sentinel;
use Session;
use View;
use DB;
use Datatables;
use Input;
use Response;
use Requests;
use Validator;
use Storage;
use App\Helpers\datehelper;
use Maatwebsite\Excel\Facades\Excel;


class CustomerPointsController extends CodespurController
{
    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    function __construct()
    {
    	$this->date=datehelper::dateformat();
    }
    public function customer_point_history(Request $request, $userid = null)
    {
    	$PARENT_ID=1;
 		$users=User::select('id','full_name','mobileno')->orderBy('full_name','ASC')->get();

		// What the filter boxes were last searched with, kept in the address.
		$chosen = array();
		foreach (array('mobileno', 'state', 'city', 'dealer', 'balance') as $name) {
			$value = $request->query($name);
			$chosen[$name] = is_string($value) ? trim($value) : '';
		}
		list($states, $cities) = $this->customerPlaces();
		$dealers = $this->customerDealers();

		// The table loads its rows from customer_point_history_data().
    	return view('admin.customer-points.customer-point-history',compact('PARENT_ID','users','userid','chosen','states','cities','dealers'));
    }

	/** The ids of the customers who can appear in the table: those with point records. */
	private function customerIdsWithPoints()
	{
		return CustomerPoints::select('user_id')->toBase();
	}

	/** The states of those customers, and the cities found in each state. */
	private function customerPlaces()
	{
		$states = $cities = array();
		$rows = DB::table('users')->whereIn('id', $this->customerIdsWithPoints())->select('state', 'city')->distinct()->get();

		foreach ($rows as $row) {
			$state = trim((string) $row->state);
			$city  = trim((string) $row->city);
			$key   = mb_strtolower($state);
			if ($state !== '' && !isset($states[$key])) {
				$states[$key] = $state;
			}
			if ($city !== '') {
				$cities[$key.'|'.mb_strtolower($city)] = array('state' => $key, 'city' => $city);
			}
		}
		natcasesort($states);
		$cities = collect($cities)->sortBy(function ($place) { return mb_strtolower($place['city']); })->values()->all();

		return array(array_values($states), $cities);
	}

	/** The dealers those customers are linked to. */
	private function customerDealers()
	{
		$linked = DB::table('users')->whereIn('id', $this->customerIdsWithPoints())->select('dealer_id');

		return DB::table('dealers')->whereIn('user_id', $linked)->orderBy('dealer_name')->get(array('user_id', 'dealer_name'))->unique('user_id');
	}

    /** One page of customers with their point totals, for the history table. */
    public function customer_point_history_data(Request $request)
    {
		// Wrapped, so the table can search and sort by any column, totals included.
		return Datatables::of(DB::query()->fromSub($this->customerTotals($request)->toBase(), 'history'))->make(true);
    }

    /** Each customer's totals, added up once in a single pass. */
    private function customerTotals(Request $request)
    {
		$points = DB::getTablePrefix().'customer_points';
		$earned   = "SUM(CASE WHEN $points.transaction_type = 'Earn' THEN $points.point ELSE 0 END)";
		$redeemed = "SUM(CASE WHEN $points.transaction_type = 'Redeem' THEN $points.point ELSE 0 END)";
		$revoked  = "SUM(CASE WHEN $points.transaction_type = 'Revoke' THEN $points.point ELSE 0 END)";
		$balance  = "$earned - $redeemed - $revoked";

		$totals = CustomerPoints::select(
				'users.id','users.full_name','users.mobileno','users.city','users.state',
				DB::raw("$earned as total_earned"),
				DB::raw("$redeemed as total_redeemed"),
				DB::raw("$revoked as total_revoked"),
				DB::raw("$balance as balance")
			)
			->join('users','users.id','customer_points.user_id')
			->groupBy('users.id','users.full_name','users.mobileno','users.city','users.state');

		// The filter boxes. Each one is ignored while it is empty.
		if ($request->filled('user')) {
			$totals->where('users.id', $request->input('user'));
		}
		if ($request->filled('mobileno')) {
			// Any part of the number. % and _ are searched as typed.
			$totals->where('users.mobileno', 'like', '%'.addcslashes($request->input('mobileno'), '%_\\').'%');
		}
		foreach (array('state', 'city') as $place) {
			if ($request->filled($place)) {
				$totals->whereRaw('TRIM('.DB::getTablePrefix().'users.'.$place.') = ?', array($request->input($place)));
			}
		}
		if ($request->filled('dealer')) {
			$totals->where('users.dealer_id', $request->input('dealer'));
		}
		if ($request->input('balance') === 'available') {
			$totals->havingRaw("$balance > 0");
		} elseif ($request->input('balance') === 'none') {
			$totals->havingRaw("$balance <= 0");
		}

		return $totals;
    }

 	public function exportExcel(Request $request)
	{
		$export = new \App\Exports\SheetExport(
			$this->customerTotals($request)->orderBy('users.id'),
			array('User Id', 'Name', 'Mobile No.', 'City', 'State', 'Total Earned', 'Total Redeem', 'Total Revoked', 'Point Balance'),
			function ($row) {
				return array(
					(int) $row->id, $row->full_name, $row->mobileno, $row->city, $row->state,
					(float) $row->total_earned, (float) $row->total_redeemed, (float) $row->total_revoked, (float) $row->balance,
				);
			}
		);

		return \Maatwebsite\Excel\Facades\Excel::download($export, 'Customer-Transaction-Summary-'.date('d-m-Y').'.xlsx');
	}




    public function reward_redemption_history()
    {

    	$PARENT_ID=68;

    	return view('admin.customer-points.reward_redemption_history',compact('PARENT_ID'));
    }

    public function reward_redemption_history_data()
    {


    	$data = CustomerPoints::select('users.full_name','customer_rewards.reward','customer_rewards.image','customer_rewards.qualification_points',
    		'customer_points.id',DB::raw("DATE_FORMAT(tbl_customer_points.created_at,'%d %M  %Y') as add_date")
    	)
    	->join('customer_rewards','customer_rewards.id','customer_points.reward_id')
    	->join('users','users.id','customer_points.user_id')
    	->where('customer_points.transaction_type','Redeem')
    	->groupBy('customer_points.id')
    	->get();


    	return Datatables::of($data)
		         //~ ->addColumn('actions', '
              		//~ ')
       //~ ->rawColumns(['actions'])
    	->make(true);




			//echo  "<pre>"; print_r($history); die;



    }


















    /****************************************************************	 customer_rewards  ************************************/

    public function customer_rewards()
    {
		//echo "done"; die;



    	$query = CustomerRewards::select('customer_rewards.*');
    	$query->addSelect(DB::raw("(SELECT COUNT(tbl_customer_points.reward_id) FROM tbl_customer_points WHERE (tbl_customer_points.reward_id = tbl_customer_rewards.id)) as total_red"));

    	$data = $query->orderBy('id','DESC')->get();

		//echo  "<pre>"; print_r($data); die;
		        // get();
    	$PARENT_ID=68;
    	return view('admin.customer-points.customer_rewards',compact('PARENT_ID','data'));
    }

    public function customer_rewards_add($ID=NULL)
    {
    	$PARENT_ID=68;
    	if($ID)
    	{
    		$data=CustomerRewards::find($ID);
    		if(count($data)==0)
    		{
    			$messgae="This is not valid action, data not found.";
    			return redirect('admin.customer.rewards')->with('error', trans($messgae));
    		}


    		return view('admin.customer-points.customer_rewards_add',compact('PARENT_ID','data'));

    	}


		//echo "done"; die;

    	return view('admin.customer-points.customer_rewards_add',compact('PARENT_ID'));
    }

    public function customer_rewards_add_post(Request $request, $id=null){


    	if($id!=null)
    	{
    		if($request->product_image)
    			$rules['image']			= "mimes:jpg,jpeg,png";
    	}
    	else
    	{
    		$rules['image']			= "required|mimes:jpg,jpeg,png";
    	}

    	$input=$request->all();
    	$rules['qualification_points'] 		= "required|numeric";
    	$rules['reward'] 		= "required";
    	$rules['description'] 		= "required";
			//$rules['image'] 		= "required|mimes:jpg,jpeg,png";


    	$msg							= "Please fill required fields.";
    	$msgHead						= "Error !";
    	$msgType						= "error";
    	$validator = Validator::make($request->all(), $rules);
    	if ($validator->fails()) {
    		return response()->json(['errorArray'=>$validator->errors(),'msg'=>$msg,'msgHead'=>$msgHead,'msgType'=>$msgType,'slideToTop'=>'yes']);
    	}
    	else{


    		$file = $request->file('image');


    		if (!empty($file))
    		{
    			$extension = $file->extension();
    			$folderName = '/customer-reward';
    			$safeName = str_random(10) . '.' . $extension;
    			@mkdir($folderName,0777,true);
    			@chmod($folderName,0777);
    			Storage::disk('uploads')->putFileAs($folderName, $file,$safeName);
    			$input_save['image'] = $safeName;

    		}


    		$input_save['qualification_points']    = $request->get('qualification_points');
    		$input_save['reward'] = $request->get('reward');
    		$input_save['description'] = $request->get('description');

    		$data = CustomerRewards::updateOrCreate(['id' => $id],$input_save);



    		$output['PARENT_ID']		= 3;
    		$output['msg']				= "Point Settings Settings Updated Successfully.";
    		$output['msgHead']			= "Success ! ";
    		$output['msgType']			= "success";
    		$output['status']			= 'success';
    		$output['resetform']	    = true;
    		$output['slideToTop']		= true;
    		$output['url']		        = route('admin.customer.rewards');

    		return json_encode($output);
    	}
    }

    public function getModalDelete($id)
    {
    	$confirm_route = $error = null;

    	$model='Reward';
    	$confirm_route = route('final-delete/admin_manager', ['id' => $id]);



    	return View('admin/layouts/delete_modal_confirmation', compact('confirm_route','model','error'));
    }
    public function deleteRecord($id){
		// echo "delete"; die;
    	try {


    		$result=DB::table('customer_rewards')->where('id',$id)->delete();



    		$notification = array(
    			'message' => 'Record deleted successfully.',
    			'alert-type' => 'success'
    		);

    		return Redirect::to('cpmin/customer-rewards')->with($notification);


    	} catch (ModelNotFoundException $e) {
    		return Response::view('404', array(), 404);
    	}
    }


}
