<?php 

function PrettyPrint(){


}


function Response( $code, $status, $message = "", $extra = []){


    $response = [
        "code" => $code,
        "status" => $status,
    ];

    if(!empty($message)) $response['message'] = $message ;
    if(!empty($extra)) $response = array_merge($response, $extra);

    echo json_encode($response);

}