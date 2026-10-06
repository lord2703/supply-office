@extends('errors.layout')

@section('code', (string) $exception->getStatusCode())
@section('title', $exception->getStatusCode() === 413 ? "File too large" : "Request not accepted")
@section('message', $exception->getStatusCode() === 413
    ? "The file you sent is too large. Go back and choose a smaller file."
    : "The system couldn't handle this request. Go back and try again. If it keeps happening, contact the Supply Office.")
