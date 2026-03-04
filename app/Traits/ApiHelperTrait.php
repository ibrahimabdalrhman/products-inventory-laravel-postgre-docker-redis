<?php

namespace App\Traits;


trait ApiHelperTrait
{

    public function returnAllDataJson(
        $data,
        $collection,
        $meta = '',
        $success = true,
        $code = 200
    ) {
        return response()->json([
            'success' => $success,
            'data' => $data,
            'meta' => $meta,
            'pagination' => $collection,
        ], $code);
    }


    public function returnJson(
        $data = null,
        $meta = '',
        $success = true,
        $code = 200
    ) {
        return response()->json([
            'success' => $success,
            'meta' => $meta,
            'data' => $data,
        ], $code);
    }


    public function returnSuccess(
        $meta = 'Operation done successfully',
        $data = null,
        $code = 200
    ) {
        return response()->json([
            'success' => true,
            'meta' => $meta,
            'data' => $data,
        ], $code);
    }


    public function returnWrong(
        $meta = 'Something went wrong',
        $code = 400,
        $errors = null
    ) {
        return response()->json([
            'success' => false,
            'meta' => $meta,
            'errors' => $errors,
        ], $code);
    }
}
