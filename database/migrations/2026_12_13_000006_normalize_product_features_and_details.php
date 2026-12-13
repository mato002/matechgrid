<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_features',function(Blueprint $table){$table->id();$table->foreignId('product_id')->constrained()->cascadeOnDelete();$table->string('feature');$table->unsignedInteger('sort_order')->default(0);$table->timestamps();});
        Schema::table('products',function(Blueprint $table){$table->text('target_customers')->nullable();$table->text('deployment_options')->nullable();});
        Schema::create('product_faqs',function(Blueprint $table){$table->id();$table->foreignId('product_id')->constrained()->cascadeOnDelete();$table->string('question');$table->text('answer');$table->unsignedInteger('sort_order')->default(0);$table->timestamps();});
        foreach(DB::table('products')->select('id','features')->get() as $product){$features=json_decode($product->features ?: '[]',true) ?: [];foreach($features as $order=>$feature) if(is_string($feature)&&trim($feature)!=='') DB::table('product_features')->insert(['product_id'=>$product->id,'feature'=>$feature,'sort_order'=>$order,'created_at'=>now(),'updated_at'=>now()]);}
        Schema::table('products',function(Blueprint $table){$table->dropColumn('features');});
    }
    public function down(): void
    {
        Schema::table('products',function(Blueprint $table){$table->json('features')->nullable();});
        foreach(DB::table('products')->select('id')->get() as $product){$features=DB::table('product_features')->where('product_id',$product->id)->orderBy('sort_order')->pluck('feature')->all();DB::table('products')->where('id',$product->id)->update(['features'=>json_encode($features)]);}
        Schema::dropIfExists('product_faqs');Schema::dropIfExists('product_features');
        Schema::table('products',function(Blueprint $table){$table->dropColumn(['target_customers','deployment_options']);});
    }
};
