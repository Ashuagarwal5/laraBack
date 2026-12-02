<?php
namespace App\Http\Controllers\Admin;
use App\Helpers\datehelper;
//use App\KHAgent;
use App\CustomerPoints;
use App\User;
use Datatables;
use Maatwebsite\Excel\Facades\Excel;
use DB;
use Illuminate\Http\Request;
use View;

class WalletTransactionController extends CodespurController {
	private $user_activation = true;
	function __construct() {
		$this->date = datehelper::dateformat();
	}
	public function index() {
		$PARENT_ID = 1;
		$data = 'ok';
		$users=User::select('id','full_name','mobileno')->orderBy('full_name','ASC')->get();
		return view('admin.wallet_transaction.list', compact('PARENT_ID', 'data','users'));
	}
	
	public function data(Request $request) {
		$temp = $this->withProductType($this->filtered($request))->select('customer_points.*','users.full_name','users.id as account_id', 'category.category_name as product_type', DB::raw("DATE_FORMAT(`tbl_customer_points`.created_at,'%d %M  %Y ') as add_date"));

		// Newest first, unless the table asks for another order.
		if (empty($request->input('order'))) {
			$temp = $temp->orderBy('customer_points.id', 'DESC');
		}

		// Hand over the query, not the rows: only the page on screen is then
		// read from the database. Columns are named with their table, because
		// both tables have an "id" and a "created_at".
		$prefix = DB::getTablePrefix();
		$points = $prefix.'customer_points';
		$table  = Datatables::of($temp)
			->editColumn('full_name', function ($row) {
				return $row->account_id ? $row->full_name : 'Deleted customer (ID '.$row->user_id.')';
			})
			->filterColumn('full_name', function ($query, $keyword) {
				$query->where(function ($name) use ($keyword) {
					$name->where('users.full_name', 'like', '%'.$keyword.'%');
					if (stripos('Deleted customer', $keyword) !== false) {
						$name->orWhereNull('users.id');
					}
				});
			})
			// Entries without a QR code have no product.
			->editColumn('product_type', function ($row) {
				return $row->product_type ?: '-';
			})
			->filterColumn('product_type', function ($query, $keyword) {
				$query->where('category.category_name', 'like', '%'.$keyword.'%');
			})
			->orderColumn('product_type', $prefix."category.category_name $1, $points.id desc")
			// The date can be searched as it is shown, or as 2026-09-25.
			->filterColumn('created_at', function ($query, $keyword) use ($points) {
				$like = '%'.preg_replace('/\s+/', ' ', trim($keyword)).'%';
				$query->whereRaw("(DATE_FORMAT($points.created_at, '%d %M %Y') like ? or $points.created_at like ?)", [$like, $like]);
			})
			->orderColumn('full_name', $prefix."users.full_name $1, $points.id desc")
			->orderColumn('id', "$points.id $1")
			->orderColumn('created_at', "$points.created_at $1, $points.id desc");

		foreach (array('qr_value', 'point', 'transaction_type') as $column) {
			$table->filterColumn($column, function ($query, $keyword) use ($column) {
				$query->where('customer_points.'.$column, 'like', '%'.$keyword.'%');
			});
			$table->orderColumn($column, "$points.$column $1, $points.id desc");
		}

		return $table->make(true);
	}
	/** Point records matching the boxes above the table, for the table and the export. */
	private function filtered(Request $request)
	{
		$temp = CustomerPoints::leftJoin('users', 'users.id', 'customer_points.user_id');

		if (!empty($request->user)) {
			$temp = $temp->where('users.id', $request->user);
		}

		if (!empty($request->trasanction_from)) {
			$temp = $temp->whereDate('customer_points.created_at', '>=', $request->trasanction_from);
		}

		if (!empty($request->trasanction_to)) {
			$temp = $temp->whereDate('customer_points.created_at', '<=', $request->trasanction_to);
		}

		if (!empty($request->trasanction_type)) {
			$temp = $temp->where('customer_points.transaction_type', $request->trasanction_type);
		}

		if (!empty($request->coupon_no)) {
			$temp = $temp->where('customer_points.coupon_no', $request->coupon_no);
		}

		if (!empty($request->qr_value)) {
			$temp = $temp->where('customer_points.qr_value', $request->qr_value);
		}

		return $temp;
	}

	/** Joins the category of the QR code's product: the "Product Type". */
	private function withProductType($records)
	{
		return $records->leftJoin('products', 'products.id', 'customer_points.product_id')
			->leftJoin('category', 'category.id', 'products.category_id');
	}

	public function exportExcel(Request $request)
	{
		$records = $this->withProductType($this->filtered($request))
			->select('customer_points.*', 'users.full_name', 'users.mobileno', 'users.id as account_id', 'category.category_name')
			->orderBy('customer_points.id', 'DESC');

		$export = new \App\Exports\SheetExport(
			$records,
			array('Record ID', 'Customer ID', 'Customer Name', 'Mobile No', 'Transaction Type', 'Points', 'Balance After', 'QR Value', 'Product Type', 'Description', 'Date'),
			function ($row) {
				return array(
					$row->id,
					(int) $row->user_id,
					$row->account_id ? $row->full_name : 'Deleted customer',
					$row->mobileno,
					$row->transaction_type,
					(float) $row->point,
					$row->current_points === null ? null : (float) $row->current_points,
					$row->qr_value,
					$row->category_name,
					$row->description,
					$row->created_at ? date('d-m-Y H:i', strtotime($row->created_at)) : '',
				);
			}
		);

		return \Maatwebsite\Excel\Facades\Excel::download($export, 'Point-Transactions-'.date('d-m-Y').'.xlsx');
	}
}
