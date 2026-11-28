<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ImportUser;
use Illuminate\Support\Facades\Http;

//use Maatwebsite\Excel\Excel;

use Spatie\SimpleExcel\SimpleExcelReader;

use App\Models\User;
use App\Models\TradeMarkTicket;
use App\Models\Client;
use App\Models\Country;
use App\Models\TrademarkTicketHistory;
use App\Models\Associate;
use App\Models\Methode;
use App\Models\Procedure;
use App\Models\Applicant;
use App\Models\Message;

use Illuminate\Support\Facades\Notification;
use App\Notifications\TrademarksNotification;
use DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;

class ExcelImportController extends Controller
{
   
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:excel-import-manage', ['only' => ['delete', 'calssesView', 'deleteView', 'importView', 'proccessView', 'tests', 'proccess', 'seedingproccess']]);
    }

   public function importView(Request $request){
        if(auth()->user()->id ==1 ){
             return view('importFile'); 
        }else{
        return abort(401);
        }
       
    }
    
    public function deleteView(Request $request){
        if(auth()->user()->id ==1 ){
             return view('deleting_tms');
        }else{
        return abort(401);
        }
       
    }
    
    public function proccessView(Request $request){
        if(auth()->user()->id ==1 ){
             return view('processing_Images');
        }else{
        return abort(401);
        }
       
    }

    public function calssesView(Request $request){
      //  if(auth()->user()->id ==1 ){
             return view('calssesView');
      //  }else{
      //  return abort(401);
      //  }
       
    }
    
    
    // public function delete(Request $request){
     
    //         $startRow = (int)$request->froml;
    //         $endRow = (int)$request->tol ;
    //         $rows = [];
    //         $file = $request->file('image');
    //         $rows = Excel::toArray(null, $file);
    //         $selectedRows = array_slice($rows[0], $startRow - 1, $endRow - $startRow + 1);
    //                $ars = [];
    //          foreach ($selectedRows as $row) {
    //             $myArray = explode('/', $row[1]);
    //             array_push($ars,$myArray[6]);
    //             DB::table('trade_mark_tickets')->where('id', $myArray[6])->delete();
    //          }
    //            return redirect()->back()->with('success', 'Excel file deleted successfully.');
    // }

public function delete(Request $request)
{
    $request->validate([
        'image' => 'required|file|mimes:xlsx,xls,csv',
        'froml' => 'required|integer|min:1',
        'tol'   => 'required|integer|gte:froml',
    ]);

    $rows = Excel::toArray([], $request->file('image'));

    if (empty($rows) || empty($rows[0])) {
        return back()->withErrors('Excel file is empty.');
    }

    $selectedRows = array_slice(
        $rows[0],
        $request->froml - 1,
        $request->tol - $request->froml + 1
    );

    $ids = [];

    foreach ($selectedRows as $row) {
        if (!isset($row[1])) {
            continue;
        }

        if (preg_match('~/show/(\d+)~', $row[1], $matches)) {
            $ids[] = (int) $matches[1];
        }
    }

    if (empty($ids)) {
        return back()->withErrors('No valid ticket IDs found in selected rows.');
    }

    DB::beginTransaction();

    try {
        // عدد الموجود فعليًا في الداتابيز
        $existingCount = DB::table('trade_mark_tickets')
            ->whereIn('id', $ids)
            ->count();

        if ($existingCount === 0) {
            DB::rollBack();
            return back()->withErrors('No matching tickets found in database. Nothing was deleted.');
        }

        // الحذف الفعلي
        $deletedCount = DB::table('trade_mark_tickets')
            ->whereIn('id', $ids)
            ->delete();

        DB::commit();

        if ($deletedCount > 0) {
            return back()->with(
                'success',
                "Deleted {$deletedCount} ticket(s) successfully."
                . ($deletedCount < count($ids)
                    ? ' Some IDs were not found.'
                    : '')
            );
        }

        return back()->withErrors('Delete operation failed.');

    } catch (\Exception $e) {
        DB::rollBack();
        return back()->withErrors('Error occurred: ' . $e->getMessage());
    }
}

    
    public function proccess(Request $request){
        
                $i=null;
            for ($i=$request->from; $i < $request->to+1; $i++) { 
                DB::table('trade_mark_tickets')->where('id', $i)->update(['img_paths'=>'trademark_'.$i.'.png']);
                $i++;
                DB::table('trade_mark_tickets')->where('id', $i)->update(['img_paths'=>'trademark_'.$i.'.png']);
            }
          
               return redirect()->back()->with('success', 'Excel file deleted successfully.');
    }
    
    function seedingproccess(Request $request , Excel $excel) {
        //  return abort(401);
        // dd($request);
        $startRow = (int)$request->froml;
        $endRow = (int)$request->tol ;
        $rows = [];
        $file = $request->file('image');
        $class = (int)$request->class;
        $country = (int)$request->country;
        $rows = Excel::toArray(null, $file);
        //$imageIncrement = 0 + (int)$request->from;
        $selectedRows = array_slice($rows[0], $startRow - 1, $endRow - $startRow + 1);
            $rowValue=0;
            //set FK
        foreach ($selectedRows as $row) {
          //  dd($row);
            DB::table('products_recognisers')->insert([
                "country_id" => $country,
                "class" => $class,    
                "en_name" => $row[3],
                "ar_name"=> $row[4],
                "product_number"=>$row[7],
                 "product_number_local"=>$row[8],
                "created_at"=> Carbon::today()
              ]);
        }
        return redirect()->back()->with('success', 'Excel file imported successfully.');
    }

    function tests(Request $request , Excel $excel) {
        ini_set('memory_limit', '1024M'); // Or more if needed

            //  return abort(401);
            //  dd($request);
            $startRow = (int)$request->froml;
            $endRow = (int)$request->tol ;
            $rows = [];
            $file = $request->file('image');
            $client = (int)$request->client;
            $associate = (int)$request->associate;
            $methode = (int)$request->methode;
            $procedure = (int)$request->procedure;
            $applicant = (int)$request->applicant;
            $clientref = (int)$request->clientref;
            $aiptref = (int)$request->aiptref;
            $filing_date = (int)$request->filing_date;
            $filing_no = (int)$request->filing_no;
            $class = (int)$request->class;
            $register_no = (int)$request->register_no;
            $trademark_name = (int)$request->trademark_name;
            $notes = (int)$request->notes;
            $renewal = (int)$request->renewal;

            $rows = Excel::toArray(null, $file);
            //$imageIncrement = 0 + (int)$request->from;
            $selectedRows = array_slice($rows[0], $startRow - 1, $endRow - $startRow + 1);

               
            //  start add image (rum local only)
            
            //$i=null;
            //$country = Country::where('id', (int)$request->country)->get();
            //for ($i=$request->from; $i < $request->to+1; $i++) { 
            //    DB::table('trade_mark_tickets')->where('id', $i)->update(['img_paths'=>'trademark_'.$i.'.png']);
            //    $i++;
            //    DB::table('trade_mark_tickets')->where('id', $i)->update(['img_paths'=>'trademark_'.$i.'.png']);
            //}
            // dd(1);
            
            // end add image (rum local only)
         

                $rowValue=0;

          
                //set FK
            foreach ($selectedRows as $row) {
               
                  //////
                if(is_null($row[$associate])){  
                $associate_id = null;
                }
                elseif(!is_null($row[$associate])){
                $associate_query = Associate::where('associate_name',($row[$associate]))->get();
                if($associate_query->count() == 0){
                Associate::insertGetId([
                    'associate_name'=>($row[$associate]),
                    'img_path'=>null,
                    'country_id'=>(int)$request->country,
                    'added_by' => auth()->user()->id,
                    'created_at'=> Carbon::today()
                ]);
                }
                }
         
                /////
                if(is_null($row[$client])){  
                $client_id = null;
                }
                elseif(!is_null($row[$client])){
                $client_query = Client::where('client_name',($row[$client]))->get();
                if($client_query->count() == 0){
                 Client::insertGetId([
                    'client_name'=>$row[$client],
                    'country_id'=>(int)$request->country,
                    'type_clients_id'=>4,
                    'added_by' => auth()->user()->id,
                    'associate_id'=>2,
                    'img_path'=>null,
                    'following'=>null,
                    'created_at'=> Carbon::today()
                ]);
                }
                }
         
                //////
                if(is_null($row[$methode])){  
                    $methode_id = null;
                }
                elseif(!is_null($row[$methode])){
                $methode_query = Methode::where('_methode_name',($row[$methode]))->get();
                if($methode_query->count() == 0){
                    Methode::insertGetId([
                        '_methode_name'=>($row[$methode]),
                        'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
                        'department_id'=>auth()->user()->department_id,
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]);
                }
                }
         
                //////
                if(is_null($row[$procedure])){  
                    $procedure_id = null;
                }
                elseif(!is_null($row[$procedure])){
                $procedure_query = Procedure::where('procedure_name',($row[$procedure]))->get();
                if($procedure_query->count() == 0){
                    Procedure::insertGetId([
                        'procedure_name'=>($row[$procedure]),
                        'methode_id'=>2,
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]);
                }
                }

                //////
                if(is_null($row[$applicant])){  
                    $procedure_id = null;
                }
                elseif(!is_null($row[$applicant])){
                $applicant_query = Applicant::where('name',($row[$applicant]))->get();
                if($applicant_query->count() == 0){
                    Applicant::insertGetId([
                        'name'=>($row[$applicant]),
                        'country_id'=>$request->country,
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]);
                }
                }
            }
            //set main details
            foreach ($selectedRows as $row) {

                if (is_null($row[$trademark_name])) {
                    $row[$trademark_name] = 'no trademark filled';
                }else {
                    $row[$trademark_name] =   $row[$trademark_name];
                  
                }
                if (is_int($row[$filing_date])) {
                  $filing_date_data =   gmdate("Y-m-d", ($row[$filing_date] - 25569) * 86400);
                } else {
                    $filing_date_data = $row[$filing_date];
                }
                
                
                if (is_int($row[$renewal])) {
                  $renewal_data =   gmdate("Y-m-d", ($row[$renewal] - 25569) * 86400);
                } else {
                    $renewal_data = $row[$filing_date];
                }
               
               
                if (is_null($row[$associate])) {
                    $associate_query_data = 2;
                }else {
                    $associate_query = Associate::where('associate_name',($row[$associate]))->first();
                    $associate_query_data = $associate_query->id;
                }

                if (is_null($row[$client])) {
                    $client_query_data = 2;
                }else {
                    $client_query = Client::where('client_name',($row[$client]))->first();
                    $client_query_data = $client_query->id;
                }

                if (is_null($row[$methode])) {
                    $methode_query_data = 2;
                }else {
                    $methode_query = Methode::where('_methode_name',($row[$methode]))->first();
                    $methode_query_data = $methode_query->id;
                }

                if (is_null($row[$procedure])) {
                    $procedure_query_data = 2;
                }else {
                    $procedure_query = Procedure::where('procedure_name',($row[$procedure]))->first();
                    $procedure_query_data = $procedure_query->id;
                }

                if (is_null($row[$applicant])) {
                    $applicant_query_data = 2;
                }else {
                    $applicant_query = Applicant::where('name',($row[$applicant]))->first();
                   
                    $applicant_query_data = $applicant_query->id;
                 //   dd($applicant_query_data);
                }

                TradeMarkTicket::create([
                    'TKT_Type' => 'Seed',
                    'client_id' => $client_query_data,
                    'added_by' => auth()->user()->id,
                    'associate_id' => $associate_query_data,
                    'methode_id' => $methode_query_data,
                    'assigned_to' => null,
                    'country_id'=>$request->country,
                    'applicant_id'=> $applicant_query_data,
                    'class' => ($row[$class]),
                    'register_no'=>($row[$register_no]),
                    'procedure_id' => $procedure_query_data,
                    'clientref' => ($row[$clientref]),
                    'aiptref' => ($row[$clientref]),
                    'filing_no'=>$row[$filing_no],
                    'filing_date'=> $filing_date_data,
                    'imageexport'=> null,//"\\".$concatImage . $imageIncrement . '.png',
                    'trademark_name' => $row[$trademark_name],
                    //'trademark_brief' => null,
                    'renewal_date'=> $renewal_data,
                    'img_paths' => null,//$concatImage . $imageIncrement . '.png',
                    'folder_path' => null,
                    'related_TKT' => null,
                    'created_at'=> Carbon::today()
                ]);
                $related_TKT = TradeMarkTicket::latest()->first();

                if (is_null($row[$notes])) {
                    $notes_data = 'no comment';
                    TrademarkTicketHistory::create([
                        'type' => 'notes',
                        'comment'=>$notes_data,
                        'status'=>'done',
                        'file_path'=>null,
                        'related_TKT'=>($related_TKT->id),
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]); 
                }else if (!is_null($row[$notes])) {
                    $notes_data = $row[$notes];
                    TrademarkTicketHistory::create([
                        'type' => 'notes',
                        'comment'=>$notes_data,
                        'status'=>'done',
                        'file_path'=>null,
                        'related_TKT'=>($related_TKT->id),
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]);  
                }

                if (is_null($row[$renewal])) {}
                else if (!is_null($row[$renewal]) && is_int($row[$renewal])) {
                    $renewal_data = $row[$renewal];
                    TrademarkTicketHistory::create([
                        'type' => 'Renewal Date',
                        'comment'=> gmdate("Y-m-d", ($row[$renewal] - 25569) * 86400),
                        'status'=>'renewal date',
                        'file_path'=>null,
                        'related_TKT'=>($related_TKT->id),
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                ]);    
                    

                    $notifiedUser =  User::where('department_id', '=', 2)->get();
                    $Title = 'Renewal Date:';
                    $discription = 'Renewal Date:';
                    $date = $renewal_data;
                    $trademarks =$related_TKT->id;
                    Notification::send($notifiedUser,new TrademarksNotification($Title,$discription,$date,$trademarks));
                    Message::create([
                        "title" => $trademarks,
                        "message" => "a reminder of the deadline for this Trademark",
                        "date" => $date,
                        "department_id"=>2,
                        'created_at'=> Carbon::today()
                        ]);
                }
                else if (!is_null($row[$renewal]) && !is_int($row[$renewal])) {
                    $renewal_data = $row[$renewal];
                    TrademarkTicketHistory::create([
                        'type' => 'Renewal Date',
                        'comment'=>$row[$renewal],
                        'status'=>'renewal date',
                        'file_path'=>null,
                        'related_TKT'=>($related_TKT->id),
                        'added_by' => auth()->user()->id,
                        'created_at'=> Carbon::today()
                    ]); 
                    $notifiedUser =  User::where('department_id', '=', 2)->get();
                    $Title = 'Renewal Date:';
                    $discription = 'Renewal Date:';
                    $date = $renewal_data;
                    $trademarks =$related_TKT->id;
                    Notification::send($notifiedUser,new TrademarksNotification($Title,$discription,$date,$trademarks));
                    Message::create([
                        "title" => $trademarks,
                        "message" => "a reminder of the deadline for this Trademark",
                        "date" => $date,
                        "department_id"=>2,
                        'created_at'=> Carbon::today()
                    ]);
                }
            } 
            
               return redirect()->back()->with('success', 'Excel file imported successfully.');
            }
        }
                //extras 
                // if (is_null($row[17])) {}
                // else if (!is_null($row[17])) {
                //     TrademarkTicketHistory::create([
                //         'type' => 'Paid status',
                //         'comment'=>$row[17],
                //         'status'=>'renewal date',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]);    
                // }  
         
                // if (is_null($row[18])) {}
                // else if (!is_null($row[18])) {
                //     TrademarkTicketHistory::create([
                //         'type' => 'Sheet Number',
                //         'comment'=>$row[18],
                //         'status'=>'renewal date',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]);    
                // }  
                
                // if (is_null($row[19])) {}
                // else if (!is_null($row[19]) && is_int($row[19])) {
                //     $renewal_data = $row[$renewal];
                //     TrademarkTicketHistory::create([
                //         'type' => 'Date of transfaring',
                //         'comment'=>gmdate("Y-m-d", ($row[19] - 25569) * 86400),
                //         'status'=>'done',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]);    
                // }
                // else if (!is_null($row[19]) && !is_int($row[19])) {
                //     $renewal_data = $row[19];
                //     TrademarkTicketHistory::create([
                //         'type' => 'Date of transfaring',
                //         'comment'=>$row[19],
                //         'status'=>'done',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]); 
                // }

                // if (is_null($row[20])) {}
                // else if (!is_null($row[20]) && is_int($row[20])) {
                //     $renewal_data = $row[20];
                //     TrademarkTicketHistory::create([
                //         'type' => 'Date of payment action',
                //         'comment'=>gmdate("Y-m-d", ($row[20] - 25569) * 86400),
                //         'status'=>'done',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]);    
                // }
                // else if (!is_null($row[20]) && !is_int($row[20])) {
                //     $renewal_data = $row[20];
                //     TrademarkTicketHistory::create([
                //         'type' => 'Date of payment action',
                //         'comment'=>$row[20],
                //         'status'=>'done',
                //         'file_path'=>null,
                //         'related_TKT'=>($related_TKT->id),
                //         'added_by' => auth()->user()->id,
                //     ]); 
                // }
          
            
            























































                // //set photo
                // $country = Country::where('id', $request->country)->get();
                // $tms = DB::select('SELECT * FROM `trade_mark_tickets` WHERE DATE(created_at) = CURDATE() and `country_id` = '. $country->id .';');
                // //dd($tms);

                // $val = 1;
                // foreach ($tms as $tm) {
                //      //   dd($tm->id);
                //         $filename = 'trademark_'.$tm->id.'.png';
                //     DB::table('trade_mark_tickets')
                //     ->where('id', $tm->id)
                //     ->update([
                //         'img_paths'=>   $filename ,
                //         'imageexport' =>  $filename ,
                //     ]);
                //     if($val > 100) {$concatImage = 'image' ;}
                //     elseif($val == 100){ $concatImage = 'image' ;}
                //     elseif ($val > 10) {$concatImage = 'image0' ; }
                //     elseif($val == 10){ $concatImage = 'image0' ;}
                //     else {$concatImage = 'image00' ;}
                //     copy('C:/Users/Abdullah/Downloads/'.$country->country_name.'_files/'. $concatImage.$val . '.png','C:/Users/Abdullah/Downloads/'.$country->country_name.'_files/'. $filename .'');
                //     $val++;
                // }


                     //seed photo
                   
              
            
        //     //seed photo
        //     $counter = 0;
        //     $i=0;
        //    for ($i=$request->from; $i < $request->to+1; $i++) { 
        //    // dd(sprintf("%03d",$i));
          
        //    $counter++;
        //   //  Check to display all the items we want to.
            
        //    if($counter >= 100) {
        //     //     copy('C:/Users/Abdullah/Downloads/QA_files/'. $concatImage.$val . '.png','C:/Users/Abdullah/Downloads/QA_files/trademark_'.$related_TKT->id.'.png');
        //     }
        //    else if($counter >= 10) {
        //     //     copy('C:/Users/Abdullah/Downloads/QA_files/'. $concatImage.$val . '.png','C:/Users/Abdullah/Downloads/QA_files/trademark_'.$related_TKT->id.'.png');
        //     }
        //      else {
        //     //     copy('C:/Users/Abdullah/Downloads/QA_files/'. $concatImage.$val . '.png','C:/Users/Abdullah/Downloads/QA_files/trademark_'.$related_TKT->id.'.png');
        //     }
        //     // $related_TKTs = TradeMarkTicket::where('country_id',$request->country)->get();
        //     // //dd($related_TKTs);
        //     // $val = 0;
        //     // foreach ($related_TKTs as $related_TKT) {
        //     //    // dd($related_TKT->id);
        //     //     DB::table('trade_mark_tickets')
        //     //     ->where('id', $related_TKT->id)
        //     //     ->where('created_at',Carbon::today())
        //     //     ->update([
        //     //     'imageexport'=>   'trademark_'.$related_TKT->id.'.png' , 
        //     //     'img_paths'=> 'trademark_'.$related_TKT->id.'.png' ,
        //     //     ]);
        //     //     if($val > 100) {$concatImage = 'image' ;}
        //     //     elseif($val == 100){ $concatImage = 'image' ;}
        //     //     elseif ($val > 10) {$concatImage = 'image0' ; }
        //     //     elseif($val == 10){ $concatImage = 'image0' ;}
        //     //     else {$concatImage = 'image00' ;}
        //     //     copy('C:/Users/Abdullah/Downloads/QA_files/'. $concatImage.$val . '.png','C:/Users/Abdullah/Downloads/QA_files/trademark_'.$related_TKT->id.'.png');
        //     //     $val++;
        //     // }

          
       
        
        




























































































//             foreach ($selectedRows as $row) {
             

//             //     if(is_null($row[1])){  
//             //         $client_id = 1;
//             //     }
//             //     elseif(!is_null($row[1])){
//             //     $client = Client::where('client_name',($row[1]))->get();
//             //    // dd($row[2]);
//             //     $country = Country::where('country_name',($row[2]))->get();
//             //   //  dd($country);
//             //     if($client->count() == 0){
//             //         $client_id = Client::insertGetId([
//             //             'client_name'=>($row[1].'  '.'[new]'),
//             //             'country_id'=>253,
//             //             'type_clients_id'=>4,
//             //             'added_by' => auth()->user()->id,
//             //             'associate_id'=>1,
//             //             'img_path'=>null,
//             //             'following'=>null,
//             //             'code'=>$row[0] .'  '.$row[2],
//             //         ]);
//             //   //  }
//             //     }
            

//              //   return redirect()->back()->with('success', 'Excel file imported successfully.');


//                 //if($rowValue > 100) {$concatImage = 'image' ;}
//                 //elseif($rowValue == 100){ $concatImage = 'image' ;}
//                 //elseif ($rowValue > 10) {$concatImage = 'image0' ; }
//                 //elseif($rowValue == 10){ $concatImage = 'image0' ;}
//                 //else {$concatImage = 'image00' ;}
                
               

              
//                //////
//                 if (is_null($row[4])) {
//                     $row[4] = 'no trademark filled';
//                 }
//                 TradeMarkTicket::create([
//                     'TKT_Type' => 'Seed',
//                     'client_id' => ($client_id),
//                     'added_by' => auth()->user()->id,
//                     'associate_id' => ($associate_id),
//                     'methode_id' => ($methode_id),
//                     'assigned_to' => auth()->user()->id,
//                     'country_id'=>$request->country,
//                     'class' => ($row[6]),
//                     'register_no'=>($row[1]),
//                     'procedure_id' => ($procedure_id),
//                     'clientref' => ($row[1]),
//                     'aiptref' => $row[1],
//                     'filing_no'=>$row[7],
//                     'filing_date'=> gmdate("Y-m-d", ($row[8] - 25569) * 86400),
//                     'imageexport'=> "\\".$concatImage . $imageIncrement . '.png',
//                     'trademark_name' => $row[4],
//                     'trademark_brief' => null,
//                     'img_paths' => $concatImage . $imageIncrement . '.png',
//                     'folder_path' => null,
//                     'related_TKT' => null,
//                 ]);
//                 $imageIncrement++;
//                 $related_TKT = TradeMarkTicket::latest()->first();
              
//                 if (is_null($row[10])) {
//                     $row[10] = 'no comment';
//                 }
//                 TrademarkTicketHistory::create([
//                     'Type' => 'Deadline',
//                     'comment'=>gmdate("Y-m-d", ($row[11] - 25569) * 86400),
//                     'status'=>'renewal date',
//                     'file_path'=>null,
//                     'related_TKT'=>($related_TKT->id),
//                     'added_by' => auth()->user()->id,
//                 ]);

//                 $rowValue++;
//                 }

//                 //seed photo
//                 $counter = 0;
//                 $i=0;
//                for ($i=$request->from; $i < $request->to+1; $i++) { 
//                // dd(sprintf("%03d",$i));
              
//                $counter++;
//               //  Check to display all the items we want to.
                
//                if($counter >= 100) {
//                   // copy('C:/Users/Abdullah/Downloads/'.$country[0]->country_name.'_files/image' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image' . $country[0]->country_name .'_'. $counter . '.png');
//                  }
//                else if($counter >= 10) {
//                   // copy('C:/Users/Abdullah/Downloads/Telegram Desktop/'.$country[0]->country_name.'_files/image0' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image0' . $counter . '.png');
//                  }
//                  else {
//                  //  copy('C:/Users/Abdullah/Downloads/Telegram Desktop/'.$country[0]->country_name.'_files/image00' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image' . $counter . '.png');
//                }
               
//            }
                
//           //  }

//              $rowValue++;
//                 return redirect()->back()->with('success', 'Excel file imported successfully.');
                
             
//             }


    
// }



// /*


        
//         $startRow = 6;
//         $endRow = 12;
//        // dd($to);
//         $file = $request->file('file');

//        // $rows = $excel->toArray(null, $file);

//        // );
//        $rows = Excel::toArray(null, $file)->skip($startRow - 1)->take($endRow - $startRow + 1);
//         dd($rows);
//         foreach ($filteredRows as $row) {

//             var_dump($row);
          
//         }


//  foreach ($rows as $row) {
//             $client = Client::where('client_name', ($data[6]))->get();
//             if($client->count() ==0){
//                $client_ID = Client::create([
//                     'client_name'=>($data[6]),
//                     'country_id'=>4,
//                     'type_clients_id'=>null,
//                     'added_by' => auth()->user()->id,
//                     'associate_id'=>null,
//                     'img_path'=>null,
//                     'following'=>null,
//                     ]);
//            }
//            $client_ID = Client::where('client_name', ($data[6]))->get();
           
//            $associate = Associate::where('associate_name', ($data[7]))->get();
//             if($associate->count() == 0){
//             Associate::create([
//                 'associate_name'=>($data[7]),
//                 'img_path'=>null,
//                 'country_id'=>4,
//                 'added_by' => auth()->user()->id,
//                 ]);
           
//             }
//             $associate_ID = Associate::where('associate_name', ($data[7]))->get();

//             $methode = Methode::where('_methode_name', ($data[11]))->get();
//             if($methode->count() == 0){
//                 Methode::create([
//                 '_methode_name'=>($data[11]),
//                 'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
//                 'department_id'=>1,
//                 'added_by' => auth()->user()->id,
//                 ]);
           
//             }
//             $methode_ID = Methode::where('_methode_name', ($data[11]))->get();
//           //  dd($methode_ID);
//             $procedure = Procedure::where('procedure_name', ($data[5]))->get();
//             if($procedure->count() == 0){
//                 Procedure::create([
//                 'procedure_name'=>($data[5]),
//                 'methode_id'=>($methode_ID[0]->id),
//                 'added_by' => auth()->user()->id,
//                 ]);           
//             }
//             $procedure_ID = Procedure::where('procedure_name', ($data[5]))->get();

//          //   dd(gettype($associate_ID[0]->id));

//             $country = Country::where('country_name', 'Qatar')->get();

//             TradeMarkTicket::create([
                
//                 'TKT_Type' => 'new Ticket',
            
//                 'client_id' => ($client_ID[0]->id),
//                 'added_by' => auth()->user()->id,
//                 'associate_id' => ($associate_ID[0]->id),
//                 'methode_id' => ($methode_ID[0]->id),
//                 'assigned_to' => null,
            
//                 'class' => ($data[3]),
//                 'procedure_id' => ($procedure_ID[0]->id),

//                 'clientref' => ($data[0]),
//                 'aiptref' => null,

//                 'trademark_name' => ($data[1]),
//                 'trademark_brief' => 'null',
//                 'img_paths' => null,
//                 'folder_path' => null,
//                 'related_TKT' => null,         
//             ]);
//             $related_TKT = TradeMarkTicket::latest()->first();
//             //dd($related_TKT->id);
//             TrademarkTicketHistory::create([
//                 'Type' => 'filing_no',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]);

//             TrademarkTicketHistory::create([
//                 'type' => 'filing_date',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]);

//             TrademarkTicketHistory::create([    
//                 'Type' => 'Name of Applicant',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]); 























//             if(!is_null($row[12])){
                    
//                     $client = Client::where('client_name', ($row[13]))->get();
                        
//                     if($client->count() ==0){
//                         Client::create([
//                                 'client_name'=>($row[12]),
//                                 'country_id'=>$request->country,
//                                 'type_clients_id'=>4,
//                                 'added_by' => auth()->user()->id,
//                                 'associate_id'=>$associate_id,
//                                 'img_path'=>null,
//                                 'following'=>null,
//                         ]);
//                     }
//                 }
//                 $client_query = Client::where('client_name', ($row[12]))->get();
//                 if($client_query->count() == 0){
//                     $client_id = null;
//                 }else {
//                     $client_id =  $client_query[0]->id;
//                 }




//                 $methode = Methode::where('_methode_name', ($row[9]))->get();
//                 if($methode->count() == 0){
//                     Methode::create([
//                     '_methode_name'=>($row[9]),
//                     'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
//                     'department_id'=>auth()->user()->department_id,
//                     'added_by' => auth()->user()->id,
//                     ]);
//                 }
//                 $methode_query = Methode::where('_methode_name', ($row[9]))->get();
//                 if($methode_query->count() == 0){
//                     $methode_id = null;
//                 }else {
//                     $methode_id =  $methode_query[0]->id ;
//                 }

//                 if(!is_null($row[2])){  
//                 $procedure = Procedure::where('procedure_name', ($row[2]))->get();
//                 if($procedure->count() == 0){
//                     Procedure::create([
//                     'procedure_name'=>($row[2]),
//                     'methode_id'=>($methode_id),
//                     'added_by' => auth()->user()->id,
//                     ]);           
//                 }
//                 }
//                 $procedure_query = Procedure::where('procedure_name', ($row[2]))->get();
//                 if($procedure_query->count() == 0){
//                     $procedure_id = null;
//                 }else {
//                     $procedure_id =  $procedure_query[0]->id ;
//                 }








//                 // $image = 'C:/Users/Abdullah/Downloads/Telegram Desktop/Qatar_files/image00' . 1 ;
//              //  dd($image);

//               //  dd($row[2]);
              
//             //  $imageIncrement = 0 + (int)$request->from;
































































































//                   //$excel_date_cell = $row[15];
             
//                 // $excel_date_cell = 36841;
//                 // $UNIX_DATE_FORMAT = ($excel_date_cell - 25569) * 86400;
//                 // $original_date_format = gmdate("Y-m-d", $UNIX_DATE_FORMAT);
//                 // dd($original_date_format); //2000-11-11

              
//                 if($rowValue > 100) {$concatImage = 'image' ;}
//                 elseif($rowValue == 100){ $concatImage = 'image' ;}
//                 elseif ($rowValue > 10) {$concatImage = 'image0' ; }
//                 elseif($rowValue == 10){ $concatImage = 'image0' ;}
//                 else {$concatImage = 'image00' ;}
                
//                 $rowValue++;

//                 //////
//                 if(is_null($row[13])){  
//                     $associate_id = 1;
//                 }
//                 elseif(!is_null($row[13])){
//                 $associate = Associate::where('associate_name',($row[13]))->get();
//                 if($associate->count() == 0){
//                     Associate::insertGetId([
//                         'associate_name'=>($row[13]),
//                         'img_path'=>null,
//                         'country_id'=>$request->country,
//                         'added_by' => auth()->user()->id,
//                     ]);

//                     $associate_id = Associate::orderByDesc('id');
                   
//                 }
//                 }
         
//                 /////
//                 if(is_null($row[12])){  
//                     $client_id = 1;
//                 }
//                 elseif(!is_null($row[12])){
//                 $client = Client::where('client_name',($row[12]))->get();
//                 if($client->count() == 0){
//                     $client_id = Client::insertGetId([
//                         'client_name'=>($row[12]),
//                         'country_id'=>$request->country,
//                         'type_clients_id'=>4,
//                         'added_by' => auth()->user()->id,
//                         'associate_id'=>$associate_id,
//                         'img_path'=>null,
//                         'following'=>null,
//                     ]);
//                 }
//                 }
         
//                 //////
//                 if(is_null($row[9])){  
//                     $methode_id = 1;
//                 }
//                 elseif(!is_null($row[9])){
//                 $methode = Methode::where('_methode_name',($row[9]))->get();
//                 if($methode->count() == 0){
//                     $methode_id = Methode::insertGetId([
//                         '_methode_name'=>($row[9]),
//                         'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
//                         'department_id'=>auth()->user()->department_id,
//                         'added_by' => auth()->user()->id,
//                     ]);
//                 }
//                 }
         
//                 //////
//                 if(is_null($row[3])){  
//                     $procedure_id = 1;
//                 }
//                 elseif(!is_null($row[3])){
//                 $procedure = Procedure::where('procedure_name',($row[3]))->get();
//                 if($procedure->count() == 0){
//                     $procedure_id = Procedure::insertGetId([
//                         'procedure_name'=>($row[3]),
//                         'methode_id'=>($methode_id),
//                         'added_by' => auth()->user()->id,
//                     ]);
//                 }
//                 }
                
//                //////
//                 if (is_null($row[4])) {
//                     $row[4] = 'no trademark filled';
//                 }
//                 TradeMarkTicket::create([
//                     'TKT_Type' => 'Seed',
//                     'client_id' => ($client_id),
//                     'added_by' => auth()->user()->id,
//                     'associate_id' => ($associate_id),
//                     'methode_id' => ($methode_id),
//                     'assigned_to' => auth()->user()->id,
//                     'country_id'=>$request->country,
//                     'class' => ($row[6]),
//                     'register_no'=>($row[1]),
//                     'procedure_id' => ($procedure_id),
//                     'clientref' => ($row[1]),
//                     'aiptref' => $row[1],
//                     'filing_no'=>$row[7],
//                     'filing_date'=> gmdate("Y-m-d", ($row[8] - 25569) * 86400),
//                     'imageexport'=> "\\".$concatImage . $imageIncrement . '.png',
//                     'trademark_name' => $row[4],
//                     'trademark_brief' => null,
//                     'img_paths' => $concatImage . $imageIncrement . '.png',
//                     'folder_path' => null,
//                     'related_TKT' => null,
//                 ]);
//                 $imageIncrement++;
//                 $related_TKT = TradeMarkTicket::latest()->first();
              
//                 if (is_null($row[10])) {
//                     $row[10] = 'no comment';
//                 }
//                 TrademarkTicketHistory::create([
//                     'Type' => 'Deadline',
//                     'comment'=>gmdate("Y-m-d", ($row[11] - 25569) * 86400),
//                     'status'=>'renewal date',
//                     'file_path'=>null,
//                     'related_TKT'=>($related_TKT->id),
//                     'added_by' => auth()->user()->id,
//                 ]);

              
    
                
//             }


//             return redirect()->back()->with('success', 'Excel file imported successfully.');






















//  public function import(Request $request){
//         dd($request);
//        // Excel::import(new ImportUser, $request->file('file'));
//       // dd($request->file('file'));
//        $file = $request->file('image');
//      //  dd($file->getPathname());
      
//        $fileContents = file($file->getPathname());
//                 $incr=0 ;
//              //   dd($fileContents);    
//        foreach ($fileContents as $line) {
//              $associate_ID = 0;
//             $data = str_getcsv($line);
//          //   dd($data);
//             $client = Client::where('client_name', ($data[6]))->get();
//             if($client->count() ==0){
//                $client_ID = Client::create([
//                     'client_name'=>($data[6]),
//                     'country_id'=>4,
//                     'type_clients_id'=>null,
//                     'added_by' => auth()->user()->id,
//                     'associate_id'=>null,
//                     'img_path'=>null,
//                     'following'=>null,
//                     ]); 
//            }
//            $client_ID = Client::where('client_name', ($data[6]))->get();
           
//            $associate = Associate::where('associate_name', ($data[7]))->get();
//             if($associate->count() == 0){
//             Associate::create([
//                 'associate_name'=>($data[7]),
//                 'img_path'=>null,
//                 'country_id'=>4,
//                 'added_by' => auth()->user()->id,
//                 ]);
           
//             }
//             $associate_ID = Associate::where('associate_name', ($data[7]))->get();

//             $methode = Methode::where('_methode_name', ($data[11]))->get();
//             if($methode->count() == 0){
//                 Methode::create([
//                 '_methode_name'=>($data[11]),
//                 'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
//                 'department_id'=>1,
//                 'added_by' => auth()->user()->id,
//                 ]);
           
//             }
//             $methode_ID = Methode::where('_methode_name', ($data[11]))->get();
//           //  dd($methode_ID);
//             $procedure = Procedure::where('procedure_name', ($data[5]))->get();
//             if($procedure->count() == 0){
//                 Procedure::create([
//                 'procedure_name'=>($data[5]),
//                 'methode_id'=>($methode_ID[0]->id),
//                 'added_by' => auth()->user()->id,
//                 ]);           
//             }
//             $procedure_ID = Procedure::where('procedure_name', ($data[5]))->get();

//          //   dd(gettype($associate_ID[0]->id));

//             $country = Country::where('country_name', 'Qatar')->get();

//             TradeMarkTicket::create([
                
//                 'TKT_Type' => 'new Ticket',
            
//                 'client_id' => ($client_ID[0]->id),
//                 'added_by' => auth()->user()->id,
//                 'associate_id' => ($associate_ID[0]->id),
//                 'methode_id' => ($methode_ID[0]->id),
//                 'assigned_to' => null,
            
//                 'class' => ($data[3]),
//                 'procedure_id' => ($procedure_ID[0]->id),

//                 'clientref' => ($data[0]),
//                 'aiptref' => null,

//                 'trademark_name' => ($data[1]),
//                 'trademark_brief' => 'null',
//                 'img_paths' => null,
//                 'folder_path' => null,
//                 'related_TKT' => null,         
//             ]);
//             $related_TKT = TradeMarkTicket::latest()->first();
//             //dd($related_TKT->id);
//             TrademarkTicketHistory::create([
//                 'Type' => 'filing_no',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]);

//             TrademarkTicketHistory::create([
//                 'type' => 'filing_date',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]);

//             TrademarkTicketHistory::create([    
//                 'Type' => 'Name of Applicant',
//                 'comment'=>'added by system',
//                 'status'=>'ok',
//                 'file_path'=>null,
//                 'related_TKT'=>($related_TKT->id),
//                 'added_by' => auth()->user()->id,
//             ]);    
//        }  
//        return redirect()->route('home')->with('success', 'CSV file imported successfully.');
//        // return redirect()->back();
//     }



























































































//              function tests(Request $request , Excel $excel) {

//       //  dd($request);
//             $startRow = (int)$request->froml;
//             $endRow = (int)$request->tol ;
//             $rows = [];
//             $file = $request->file('image');
//             $rows = Excel::toArray(null, $file);
//             $imageIncrement = 0 + (int)$request->from;
//             $selectedRows = array_slice($rows[0], $startRow - 1, $endRow - $startRow + 1);

//          // dd($selectedRows); 
//             $counter = 0;
//             $i=0;
//             $country = Country::where('id', $request->country)->get();
//            // dd($country[0]->country_name);
//         //    mkdir('public/TradeMarksLogo');
//             for ($i=$request->from; $i < $request->to+1; $i++) { 
//                 //dd(sprintf("%03d",$i));
              
//                 $counter++;
//                 // Check to display all the items we want to.
                
//                 if($counter >= 100) {
//                     copy('C:/Users/Abdullah/Downloads/Telegram Desktop/'.$country[0]->country_name.'_files/image' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image' . $country[0]->country_name .'_'. $counter . '.png');
//                   }
//                 else if($counter >= 10) {
//                     copy('C:/Users/Abdullah/Downloads/Telegram Desktop/'.$country[0]->country_name.'_files/image0' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image0' . $counter . '.png');
//                   }
//                   else {
//                     copy('C:/Users/Abdullah/Downloads/Telegram Desktop/'.$country[0]->country_name.'_files/image00' . $counter . '.png','public/TradeMarksLogo/'.$request->country.'_image' . $counter . '.png');
//                 }
               
//             }
//           //  dd($selectedRows);
//                 $rowValue=1;

                
              
//             foreach ($selectedRows as $row) {
              
              

              
//                 if($rowValue > 100) {$concatImage = 'image' ;}
//                 elseif($rowValue == 100){ $concatImage = 'image' ;}
//                 elseif ($rowValue > 10) {$concatImage = 'image0' ; }
//                 elseif($rowValue == 10){ $concatImage = 'image0' ;}
//                 else {$concatImage = 'image00' ;}
                
//                 $rowValue++;

//                 //////
//                 if(is_null($row[13])){  
//                     $associate_id = 1;
//                 }
//                 elseif(!is_null($row[13])){
//                 $associate = Associate::where('associate_name',($row[13]))->get();
//                 if($associate->count() == 0){
//                     Associate::insertGetId([
//                         'associate_name'=>($row[13]),
//                         'img_path'=>null,
//                         'country_id'=>$request->country,
//                         'added_by' => auth()->user()->id,
//                     ]);

//                     $associate_id = Associate::orderByDesc('id');
                   
//                 }
//                 }
         
//                 /////
//                 if(is_null($row[12])){  
//                     $client_id = 1;
//                 }
//                 elseif(!is_null($row[12])){
//                 $client = Client::where('client_name',($row[12]))->get();
//                 if($client->count() == 0){
//                     $client_id = Client::insertGetId([
//                         'client_name'=>($row[12]),
//                         'country_id'=>$request->country,
//                         'type_clients_id'=>4,
//                         'added_by' => auth()->user()->id,
//                         'associate_id'=>$associate_id,
//                         'img_path'=>null,
//                         'following'=>null,
//                     ]);
//                 }
//                 }
         
//                 //////
//                 if(is_null($row[9])){  
//                     $methode_id = 1;
//                 }
//                 elseif(!is_null($row[9])){
//                 $methode = Methode::where('_methode_name',($row[9]))->get();
//                 if($methode->count() == 0){
//                     $methode_id = Methode::insertGetId([
//                         '_methode_name'=>($row[9]),
//                         'color'=>'#'.str_pad(dechex(rand(0x000000, 0xFFFFFF)), 6, 0, STR_PAD_LEFT),
//                         'department_id'=>auth()->user()->department_id,
//                         'added_by' => auth()->user()->id,
//                     ]);
//                 }
//                 }
         
//                 //////
//                 if(is_null($row[3])){  
//                     $procedure_id = 1;
//                 }
//                 elseif(!is_null($row[3])){
//                 $procedure = Procedure::where('procedure_name',($row[3]))->get();
//                 if($procedure->count() == 0){
//                     $procedure_id = Procedure::insertGetId([
//                         'procedure_name'=>($row[3]),
//                         'methode_id'=>($methode_id),
//                         'added_by' => auth()->user()->id,
//                     ]);
//                 }
//                 }

//                //////
//                 if (is_null($row[4])) {
//                     $row[4] = 'no trademark filled';
//                 }
//                 TradeMarkTicket::create([
//                     'TKT_Type' => 'Seed',
//                     'client_id' => ($client_id),
//                     'added_by' => auth()->user()->id,
//                     'associate_id' => ($associate_id),
//                     'methode_id' => ($methode_id),
//                     'assigned_to' => auth()->user()->id,
//                     'country_id'=>$request->country,
//                     'class' => ($row[6]),
//                     'register_no'=>($row[1]),
//                     'procedure_id' => ($procedure_id),
//                     'clientref' => ($row[1]),
//                     'aiptref' => $row[1],
//                     'filing_no'=>$row[7],
//                     'filing_date'=> gmdate("Y-m-d", ($row[8] - 25569) * 86400),
//                     'imageexport'=> "\\".$concatImage . $imageIncrement . '.png',
//                     'trademark_name' => $row[4],
//                     'trademark_brief' => null,
//                     'img_paths' => $concatImage . $imageIncrement . '.png',
//                     'folder_path' => null,
//                     'related_TKT' => null,
//                 ]);
//                 $imageIncrement++;
//                 $related_TKT = TradeMarkTicket::latest()->first();
              
//                 if (is_null($row[10])) {
//                     $row[10] = 'no comment';
//                 }
//                 TrademarkTicketHistory::create([
//                     'Type' => 'Deadline',
//                     'comment'=>gmdate("Y-m-d", ($row[11] - 25569) * 86400),
//                     'status'=>'renewal date',
//                     'file_path'=>null,
//                     'related_TKT'=>($related_TKT->id),
//                     'added_by' => auth()->user()->id,
//                 ]);

              
    
                
//             }


//             return redirect()->back()->with('success', 'Excel file imported successfully.');
        
//             }






















            























// */




















































//   //  dd($associate_id);

//                 // $associate_query = Associate::where('associate_name', ($row[13]))->get();
//                 // if($associate_query->count() == 0){
//                 //     $associate_id = 1;
//                 // }else {
//                 //     $associate_id =  $associate_query[0]->id ;
//                 // }