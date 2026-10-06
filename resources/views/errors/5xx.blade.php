@extends('errors.layout')

@section('code', (string) $exception->getStatusCode())
@section('title', "Something went wrong")
@section('message', "An unexpected error happened on our side. Please try again in a moment. If it keeps happening, contact the Supply Office.")
