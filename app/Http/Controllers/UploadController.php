<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
class UploadController extends Controller {
 public function image(Request $r){ $r->validate(['image'=>'required|image|mimes:jpg,jpeg,png,webp,gif|max:2048']);
  return ['url'=>'/storage/'.$r->file('image')->store('uploads','public')]; }
}
