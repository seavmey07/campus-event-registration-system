<?php
namespace Tests\Feature;
use App\Models\{Event,Registration,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
/**
 * Page-rendering, check-in timestamp, closed-event, role and timezone checks.
 * Uses RefreshDatabase: run only against the SQLite in-memory database from phpunit.xml.
 */
class CampusEventsPagesTest extends TestCase
{
    use RefreshDatabase;
    private function u($role,$name=null){ $u=User::factory()->create($name?['name'=>$name]:[]); $u->role=$role; $u->save(); return $u; }
    public function test_all_role_pages_render_and_main_rules_hold(): void
    {
        $this->withoutVite();
        $org=$this->u('organizer'); $adm=$this->u('admin'); $att=$this->u('attendee','សុខា Khmer');
        $ev=Event::create(['organizer_id'=>$org->id,'title'=>'TEST A','description'=>'d','venue'=>'v','event_date'=>now()->addDays(2),'capacity'=>3,'status'=>'approved']);
        $pend=Event::create(['organizer_id'=>$org->id,'title'=>'TEST P','event_date'=>now()->addDays(2),'capacity'=>3,'status'=>'pending']);
        $this->get('/')->assertOk();
        $this->actingAs($att)->get('/')->assertOk();
        $this->actingAs($att)->post(route('attendee.events.register',$ev));
        $reg=Registration::first();
        foreach(['/dashboard'=>302,'/attendee/dashboard'=>200,'/attendee/events'=>200,"/attendee/events/{$ev->id}"=>200,'/attendee/registrations'=>200,"/attendee/registrations/{$reg->id}/ticket"=>200,'/profile'=>200] as $url=>$code)
            $this->actingAs($att)->get($url)->assertStatus($code);
        $r=$this->actingAs($att)->get("/attendee/registrations/{$reg->id}/ticket"); $r->assertSee('data:image/svg+xml;base64',false)->assertSee($reg->ticket_code);
        foreach(['/organizer/dashboard','/organizer/events','/organizer/events/create',"/organizer/events/{$pend->id}/edit","/organizer/events/{$ev->id}/check-in","/organizer/events/{$ev->id}/report","/organizer/events/{$ev->id}/report?status=checked_in","/organizer/events/{$ev->id}/report?status=zzz"] as $url)
            $this->actingAs($org)->get($url)->assertOk();
        $this->actingAs($org)->post("/organizer/events/{$ev->id}/check-in",['ticket_code'=>"  {$reg->ticket_code}\n"])->assertSessionHas('success');
        $t1=$reg->fresh()->checked_in_at;
        $this->travel(5)->minutes();
        $this->actingAs($org)->post("/organizer/events/{$ev->id}/check-in",['ticket_code'=>$reg->ticket_code])->assertSessionHas('error');
        $this->assertEquals($t1,$reg->fresh()->checked_in_at);
        $this->actingAs($org)->get("/organizer/events/{$ev->id}/check-in")->assertOk()->assertSee('1');
        $rep=$this->actingAs($org)->get("/organizer/events/{$ev->id}/report"); $rep->assertOk()->assertSee('100.0%',false);
        $csv=$this->actingAs($org)->get("/organizer/events/{$ev->id}/report/export")->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF",$csv); $this->assertStringContainsString('សុខា Khmer',$csv);
        foreach(['/admin/dashboard','/admin/events','/admin/events?status=all',"/admin/events/{$pend->id}"] as $url) $this->actingAs($adm)->get($url)->assertOk();
        $this->actingAs($adm)->patch("/admin/events/{$pend->id}/reject")->assertSessionHas('status');
        $this->actingAs($adm)->patch("/admin/events/{$pend->id}/approve")->assertSessionHas('error');
        // organizer close/delete rules
        $this->actingAs($org)->delete("/organizer/events/{$ev->id}")->assertSessionHas('error');
        $this->actingAs($org)->patch("/organizer/events/{$ev->id}/close")->assertSessionHas('status');
        $this->actingAs($org)->get("/organizer/events/{$ev->id}/edit")->assertForbidden();
        // closed event still checks in
        $att2=$this->u('attendee'); $ev2=Event::create(['organizer_id'=>$org->id,'title'=>'TEST C','event_date'=>now()->addDay(),'capacity'=>2,'status'=>'approved']);
        $this->actingAs($att2)->post(route('attendee.events.register',$ev2)); $r2=Registration::where('user_id',$att2->id)->first();
        $this->actingAs($org)->patch("/organizer/events/{$ev2->id}/close");
        $this->actingAs($org)->post("/organizer/events/{$ev2->id}/check-in",['ticket_code'=>$r2->ticket_code])->assertSessionHas('success');
        // role cannot be mass-assigned on register
        auth()->logout(); $this->flushSession();
        $this->post('/register',['name'=>'X','email'=>'x@example.com','password'=>'password-12345','password_confirmation'=>'password-12345','role'=>'admin']);
        $this->assertSame('attendee',User::where('email','x@example.com')->first()->role);
        // timezone
        $this->assertSame('Asia/Phnom_Penh',config('app.timezone'));
        $this->assertSame('Asia/Phnom_Penh',now()->timezoneName);
    }
}
