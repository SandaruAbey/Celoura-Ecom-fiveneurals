<?php
$root = getcwd(); require $root.'/vendor/autoload.php'; $app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{Category,Product,User,DeliveryOption};
$admin = User::where('email','admin@auth.com')->firstOrFail();
$names = ['Cinnamon','Cardamom','Black Pepper','Cloves','Nutmeg','Turmeric','Ceylon Tea','Curry Blends'];
foreach ($names as $i=>$n) {
  $c = Category::create(['name'=>$n,'slug'=>Illuminate\Support\Str::slug($n),'is_active'=>1,'created_by'=>$admin->id]);
  foreach ([1,2] as $k) Product::create(['name'=>"$n Grade $k",'description'=>"Premium $n",'price'=>20+$i*5+$k,'discount_price'=>$k==1?15+$i*5:null,'is_active'=>1,'category_id'=>$c->id,'created_by'=>$admin->id,'is_stock_available'=>1,'available_qty'=>50,'is_sell_as_a_single_item'=>0]);
}
$u = User::create(['name'=>'Test Buyer','email'=>'buyer@example.com','password'=>bcrypt('Sup3r-Secret-Pass!'),'email_verified_at'=>now()]); $u->assignRole('user');
App\Models\Configuration::query()->update(['support_phone'=>'+94 77 123 4567','facebook_url'=>'https://facebook.com/x','instagram_url'=>'https://instagram.com/x','whatsapp_number'=>'94771234567']);
echo "seeded ".Category::count()." categories, ".Product::count()." products\n";
