<?php

namespace App\Http\Controllers;
use Validator;
use JWTAuth;
use App\Message;
use Carbon\Carbon;
use XmLWriter;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class MessageController extends ApiBaseController
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function contactUsStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'message' 						=> 'required|max:255',
            
           
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        } 
        $user = JWTAuth::parseToken()->toUser();
        if(!$user){
            return  $this->sendNotOk('No  user found','31254');  
        } 
        $message = new Message;
        $message->message = $request->message;
        $saved = $user->messages()->save($message);
 
        if ($saved) {
            /*$dt = date("Ymdhms");
             $sample ='/mobileappuae/input/'.$dt.'.xml';
         
          
          
            $writer = new XMLWriter();
            $writer->openURI($sample);
            $writer->startDocument("1.0","UTF-8");
            $writer->setIndent(15);  

            $writer->startElement("xml");

            $writer->startElement("Contactdetails");

            $writer->startElement("CustomerMobile");
            $writer->text($message->user->mobileno);
            $writer->endElement();

            $writer->startElement("CustomerName");
            $writer->text($message->user->userprofile->name);
            $writer->endElement();

            $writer->startElement("Message");
            $writer->text($message->message);
            $writer->endElement();

            $writer->endElement();

            $writer->endElement();
            $writer->endDocument();
            $writer->flush();*/

            return  $this->sendOk($message,'Message saved successfully','304');  
        }

       return  $this->sendNotOk('We Cannot Process Your Request','308');  
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function MessageList()
    {
       
        $message = Message::with('user.userprofile')->orderBy('id', 'DESC')->get();
        return  $this->sendOk($message,'Message  fetched Successfully','304');  
        
    }

    public function MessageLists()
    {
       
        $message = Message::with('user.userprofile')->orderBy('id', 'DESC')->paginate(20)->toArray();
        return  $this->sendOk($message,'Message  fetched Successfully','304');  
        
    }
    public function MessagesearchLists($id)
    {
       
        $message = Message::with('user.userprofile')->whereHas('user.userprofile', function ($query) use($id) {
                 $query->where('name', 'LIKE', '%'.$id.'%');
             })->orderBy('id', 'DESC')->paginate(20)->toArray();
        return  $this->sendOk($message,'Message  fetched Successfully','304');  
        
    }

    public function messageShow($id)
{
    $cake = Message::with('user.userprofile')
    ->where('id',$id)
    ->get();

   if($cake->isempty())
   {
    return  $this->sendNotOk('Invalid Cake ID ','308');   
   }
  
        return  $this->sendOk($cake,'Cake details fetched Successfully','304');  
}

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Message  $message
     * @return \Illuminate\Http\Response
     */
    public function show(Message $message)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Message  $message
     * @return \Illuminate\Http\Response
     */
    public function edit(Message $message)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Message  $message
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Message $message)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Message  $message
     * @return \Illuminate\Http\Response
     */
    public function destroy(Message $message)
    {
        //
    }
}
