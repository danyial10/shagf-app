<?php

namespace App\Http\Controllers;
use Validator;
use App\Feedback;
use Illuminate\Http\Request;
use App\Http\Controllers\ApiBaseController as ApiBaseController;
class FeedbackController extends ApiBaseController
{
    /**
     *store feedback 
      
     * URL: http://localhost:8003/api/feedbackStore
     * METHOD: post
     *  {
      	"value":"happy",
      	"comment":"tasty and delicious"
        }
     *
     * @return \Illuminate\Http\Response
     */
    public function feedbackStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
           
            'value' 						=> 'required',
            
            
        ]);

        if($validator->fails())
        {
            return  $this->sendError('Validation Failed',$validator->messages());
        }  

        $feedback = new Feedback;
        $feedback->value = $request->value;
        
        if(isset($request->comment)){
            $feedback->comment = $request->comment;
        }
       if($feedback->save()){
            return $this->sendOk($feedback, 'Feedback saved successfully.','301');
       }
        
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function feedbackList()
    {
       
        $feedback = Feedback::orderBy('id', 'DESC')->paginate(30)->toArray();
        return  $this->sendOk($feedback,'feedback  fetched Successfully','304');  
        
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
     * @param  \App\Feedback  $feedback
     * @return \Illuminate\Http\Response
     */
    public function show(Feedback $feedback)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Feedback  $feedback
     * @return \Illuminate\Http\Response
     */
    public function edit(Feedback $feedback)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Feedback  $feedback
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Feedback $feedback)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Feedback  $feedback
     * @return \Illuminate\Http\Response
     */
    public function destroy(Feedback $feedback)
    {
        //
    }
}
