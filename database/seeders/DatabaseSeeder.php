<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use App\Models\{User,Event,TicketType};
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
class DatabaseSeeder extends Seeder {
 public function run(): void {
  $admin=User::create(['name'=>'Administrador','email'=>'admin@entradasperu.test','password'=>Hash::make('Admin12345'),'role'=>'admin','phone'=>'999999999','email_verified_at'=>now()]);
  $org=User::create(['name'=>'Eventos Perú','email'=>'organizador@entradasperu.test','password'=>Hash::make('Organizador123'),'role'=>'organizer','phone'=>'988888888','email_verified_at'=>now()]);
  $client=User::create(['name'=>'Cliente Demo','email'=>'cliente@entradasperu.test','password'=>Hash::make('Cliente12345'),'role'=>'customer','phone'=>'977777777','email_verified_at'=>now()]);
  $events=[
   ['title'=>'Concierto Folclórico - Lima','image'=>'images/events/event-1.svg','category'=>'Concierto','venue'=>'Estadio Nacional','city'=>'Lima','address'=>'Av. José Díaz s/n','description'=>'Noche de música peruana con artistas invitados y experiencia familiar.','start_at'=>now()->addDays(12)->setTime(20,0),'featured'=>true],
   ['title'=>'Festival Gastronómico Andino','image'=>'images/events/event-2.svg','category'=>'Festival','venue'=>'Centro de Convenciones','city'=>'Cusco','address'=>'Av. de la Cultura','description'=>'Sabores tradicionales, productores locales y demostraciones culinarias.','start_at'=>now()->addDays(20)->setTime(11,0),'featured'=>true],
   ['title'=>'Innovación Digital Perú 2026','image'=>'images/events/event-3.svg','category'=>'Conferencia','venue'=>'Centro de Exposiciones','city'=>'Arequipa','address'=>'Av. Independencia','description'=>'Charlas, networking y tendencias sobre tecnología e innovación.','start_at'=>now()->addDays(30)->setTime(9,0),'featured'=>true],
   ['title'=>'Sabores del Perú - Trujillo','image'=>'images/events/event-4.svg','category'=>'Gastronomía','venue'=>'Complejo Mansiche','city'=>'Trujillo','address'=>'Av. España','description'=>'Feria gastronómica con cocina regional y emprendimientos locales.','start_at'=>now()->addDays(25)->setTime(12,0),'featured'=>false],
   ['title'=>'Arte y Cultura Ayacucho','image'=>'images/events/event-5.svg','category'=>'Arte','venue'=>'Casa de la Cultura','city'=>'Ayacucho','address'=>'Centro Histórico','description'=>'Exposición, música y actividades culturales para toda la familia.','start_at'=>now()->addDays(35)->setTime(16,0),'featured'=>false],
   ['title'=>'Perú Gaming Fest','image'=>'images/events/event-6.svg','category'=>'Gaming','venue'=>'Centro de Convenciones Jockey','city'=>'Lima','address'=>'Surco','description'=>'Torneos, tecnología, demostraciones y comunidad gamer.','start_at'=>now()->addDays(42)->setTime(10,0),'featured'=>true],
   ['title'=>'Emprende Perú 2026','image'=>'images/events/event-7.svg','category'=>'Emprendimiento','venue'=>'Hotel Costa del Sol','city'=>'Piura','address'=>'Av. Loreto','description'=>'Networking y ponencias para emprendedores y pequeñas empresas.','start_at'=>now()->addDays(50)->setTime(9,30),'featured'=>false],
   ['title'=>'Tech Summit del Sur','image'=>'images/events/event-8.svg','category'=>'Tecnología','venue'=>'Centro de Convenciones','city'=>'Cusco','address'=>'Wanchaq','description'=>'Encuentro sobre software, inteligencia artificial y transformación digital.','start_at'=>now()->addDays(60)->setTime(9,0),'featured'=>true],
  ];
  foreach($events as $data){$event=$org->events()->create($data+['slug'=>Str::slug($data['title']).'-'.Str::random(5),'status'=>'published']);$event->ticketTypes()->create(['name'=>'General','description'=>'Acceso general','price'=>35,'capacity'=>300]);$event->ticketTypes()->create(['name'=>'VIP','description'=>'Acceso preferencial','price'=>80,'capacity'=>80]);}
 }
}
