<?php
namespace App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use View;
use App\Category;
use Validator;
use DB;
use Datatables;
use Illuminate\Support\Facades\Storage;
use Redirect;
use URL;
use App\Helpers\datehelper;

class CategoryController extends Controller
{
    function __construct()
	{
	 $this->date=datehelper::dateformat();
	}	
	//=================================================================//
	//================== Admin   View Function ==================//
	public function index(){
		$PARENT_ID=28;
		return view('admin.category.list',compact('PARENT_ID'));
	}
	
	 public function data()
    {
        $data = Category::select(['id','category_name','category_code','cat_description','category_icon','created_at','parent_menu','type'
        ,DB::raw("DATE_FORMAT(created_at,'%d %M  %Y') as add_date")] )
        ->where('parent_menu','=','0')
        ->orderBy('id', 'desc')->get();
         foreach($data as $key=>$value)
		 {
			if($value->parent_menu>0)
			{
				$catName=Category::select('category_name')->where('id',$value->parent_menu)->first();
				$data[$key]->parent_name=$catName['category_name'];
			}
			else
			{
				$data[$key]->parent_name="N/A";
			}
		 }
		 return Datatables::of($data)
		         ->addColumn('actions', '<div class="btn-group">
					@if($parent_menu==0)
					   
					<a class="btn btn-primary" href="{{URL::to("cpmin/category/edit/$id")}}" title="Edit"><i class="fa fa-edit"></i> </a>
					@else
					<a class="btn btn-primary" href="{{URL::to("cpmin/category/edit/sub/$parent_menu/$id")}}" title="Edit"><i class="fa fa-edit"></i> Edit</a>
					@endif
					<a class="btn btn-danger" data-toggle="modal" data-target="#modal-regular" href="{{route("confirm-delete/category", ["id" => $id])}}" title="Delete"><i class="fa fa-trash"></i> </a>
		       	</div>
              		')
       ->rawColumns(['actions'])
       ->make(true);
    }
    
    public function subindex($id){
		 $PARENT_ID=60;
		 $parent = Category::find($id);
		 if(!$parent)
		 {
			return $this->itemMissing();
		 }
		 $menuTitle = $parent->category_name;
		 return view('admin.category.list_sub',compact('id','menuTitle','PARENT_ID'));
	}

 public function subdata($id)
    {
		//echo $id; die;
        $data = Category::select(['id','category_name','cat_description','created_at','parent_menu','type'
        ,DB::raw("DATE_FORMAT(created_at,'%d %M  %Y') as add_date")] )
        ->where('parent_menu',$id)
        ->get();
         //print_r ($data); die;
         foreach($data as $key=>$value)
		 {
			if($value->parent_menu>0)
			{
				$catName=Category::select('category_name')->where('id',$value->parent_menu)->first();
				$data[$key]->parent_name=$catName['category_name'];
			}
			else
			{
				$data[$key]->parent_name="N/A";
			}
		 }
		 return Datatables::of($data)
		         ->addColumn('actions', '<div class="btn-group">
					<a class="btn btn-success" href="{{URL::to("cpmin/category/sub-list/$id")}}" title="Sub Category"><i class="fa fa-edit"></i> Sub Category</a>   
					<a class="btn btn-primary" href="{{URL::to("cpmin/category/edit/sub/$parent_menu/$id")}}" title="Edit"><i class="fa fa-edit"></i> Edit</a>
					<a class="btn btn-danger" data-toggle="modal" data-target="#modal-regular" href="{{URL::to("cpmin/category/$id/confirm-delete")}}" title="Delete"><i class="fa fa-trash"></i> Delete</a>
		       	</div>
              		')
       ->rawColumns(['actions'])
       ->make(true);
    }
    
   
	 public function create($ID=NULL)
    {
		$PARENT_ID=60;
		$type="main";
		$menuTitle = '';
		if($ID)
		{
			$data = Category::select('id','category_name','category_code','cat_description','category_icon')->where('id',$ID)->first();
			if(!$data)
			{
				return $this->itemMissing();
			}
			$route=route('updated.category', ['ID' => $ID,'type'=>$type]);
			return View('admin.category.create',compact('data','route','type','menuTitle','PARENT_ID'));
		}
		$route=route('store.category' , ['type' => $type]);
		return View('admin.category.create',compact('route','type','menuTitle','PARENT_ID'));
    }

	public function store(Request $request,$ID=NULL)
    {
		// The item code starts every QR code printed for the item, and so also
		// its image file name: letters and numbers only.
		$input = $this->validate($request, [
			'category_name'   => 'required|string|max:255',
			'category_code'   => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9]+$/'],
			'cat_description' => 'nullable|string|max:5000',
		], [
			'category_code.regex' => 'The item code can contain only letters and numbers, without spaces or symbols.',
		], [
			'category_name'   => 'item name',
			'category_code'   => 'item code',
			'cat_description' => 'item description',
		]);

		$item = $ID ? Category::find($ID) : new Category;
		if(!$item)
		{
			return $this->itemMissing();
		}

		$item->category_name   = $input['category_name'];
		$item->category_code   = $input['category_code'];
		$item->cat_description = $input['cat_description'] ?? null;
		if(!$ID)
		{
			$item->parent_menu = 0;
			$item->type        = 'main';
		}
		$item->save();

		return Redirect::route('admin.category')->with([
			'message'    => $ID ? 'Item updated successfully.' : 'Item created successfully.',
			'alert-type' => 'success',
		]);
    }

    public function createsubmenu($parent_menu=null,$ID=NULL)
    {
		$PARENT_ID=60;
		$parent = Category::find($parent_menu);
		if(!$parent)
		{
			return $this->itemMissing();
		}
		$type="sub";
		$menuTitle = $parent->category_name;
		$icon = $parent->category_icon;
		if($ID)
		{
			$data = Category::select('id','category_name','type','cat_description','category_icon')->where('id',$ID)->first();
			if(!$data)
			{
				return $this->itemMissing();
			}
			$route=route('edit.submenus', ['parent_menu' => $parent_menu,'ID'=>$ID]);
			return View('admin.category.create_sub',compact('data','route','type','menuTitle','icon','ID','parent_menu','PARENT_ID'));
		}
		$route=route('store.submenu' , ['parent_menu' => $parent_menu]);
		return View('admin.category.create_sub',compact('route','type','menuTitle','parent_menu','PARENT_ID'));
    }

    public function storeSubMenu(Request $request,$parent_menu=null,$ID=NULL)
    {
		$input = $this->validate($request, [
			'category_name'   => 'required|string|max:255',
			'cat_description' => 'nullable|string|max:5000',
		], [], [
			'category_name'   => 'name',
			'cat_description' => 'description',
		]);

		$item = $ID ? Category::find($ID) : new Category;
		if(!$item || !Category::find($parent_menu))
		{
			return $this->itemMissing();
		}

		$item->category_name   = $input['category_name'];
		$item->cat_description = $input['cat_description'] ?? null;
		$item->parent_menu     = $parent_menu;
		$item->type            = 'sub';
		if(!$ID)
		{
			$item->category_code = '';
		}
		$item->save();

		return Redirect::route('data.category',['parent_menu'=>$parent_menu])->with([
			'message'    => $ID ? 'Sub category updated successfully.' : 'Sub category created successfully.',
			'alert-type' => 'success',
		]);
    }

	private function itemMissing()
	{
		return Redirect::route('admin.category')->with([
			'message'    => 'That item no longer exists.',
			'alert-type' => 'warning',
		]);
	}


	public function getModalDelete($id = null)
    {
		$model = 'Item';
		$confirm_route = $error = null;
		$branch= Category::where('id', $id)->first();
		if (empty($branch)) {
			return Redirect::route('info');
		}
		else
		{
			$confirm_route = route('delete/category', ['banner_id' => $id]);
			return View('admin/layouts/delete_modal_confirmation', compact('error', 'model', 'confirm_route'));
		}
    }

	public function destroy($id)
	{
		$item = Category::find($id);
		if(!$item)
		{
			return $this->itemMissing();
		}
		$item->delete();

		return Redirect::route('admin.category')->with([
			'message'    => 'Item deleted successfully.',
			'alert-type' => 'success',
		]);
	}



	public function setorderlist()
	{
		$header=Category::get();
		return view('admin.category.orderlist',compact('header'));
	
	}
	public function setOrder()
	{
	echo"ds";die;
     	$order=Input::get('order');

        foreach($order as $key=> $value){

             DB::table('header_links')
						 ->where('id', $value['id'])  // find your user by their email
						->update(array('shownig_order' => $value['val']));
			}
    }
}
