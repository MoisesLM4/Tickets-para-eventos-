<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class User extends Authenticatable {
 use HasFactory, Notifiable;
 protected $fillable=['name','email','password','role','phone'];
 protected $hidden=['password','remember_token','email_verification_code_hash'];
 protected function casts(): array { return ['email_verified_at'=>'datetime','email_verification_expires_at'=>'datetime','email_verification_last_sent_at'=>'datetime','password'=>'hashed']; }
 public function events(){ return $this->hasMany(Event::class,'organizer_id'); }
 public function orders(){ return $this->hasMany(Order::class); }
 public function isAdmin(): bool { return $this->role==='admin'; }
 public function isOrganizer(): bool { return $this->role==='organizer'; }
}
