<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Thanh toán QR chuyển khoản + đối soát giao dịch ngân hàng tự động
 */
class CreateBankPaymentTables extends Migration
{
    public function up()
    {
        // Tài khoản nhận tiền (branch_id NULL = tài khoản mặc định)
        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('bank_code', 20)->comment('Mã BIN hoặc tên viết tắt theo VietQR, vd 970436 / VCB');
            $table->string('bank_name', 100);
            $table->string('account_no', 50);
            $table->string('account_name', 150);
            $table->integer('branch_id')->unsigned()->nullable()->index();
            $table->tinyInteger('status')->default(1);
            $table->timestamps();
        });

        // Link thanh toán công khai của hợp đồng – không hết hạn, số tiền theo công nợ hiện tại
        Schema::create('agreement_payment_links', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('agreement_id')->unsigned()->unique();
            $table->string('token', 64)->unique();
            $table->string('transfer_code', 30)->unique()->comment('Mã đưa vào nội dung chuyển khoản');
            $table->integer('creator_id')->unsigned()->nullable()->index();
            $table->dateTime('last_accessed_at')->nullable();
            $table->timestamps();
        });

        // Giao dịch ngân hàng đọc được (email / webhook)
        Schema::create('bank_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('source', 20)->default('email');
            $table->string('message_id', 255)->nullable()->unique();
            $table->string('bank_ref', 100)->nullable()->unique();
            $table->integer('bank_account_id')->unsigned()->nullable()->index();
            $table->bigInteger('amount');
            $table->string('content', 500)->nullable();
            $table->dateTime('transacted_at')->nullable();
            $table->longText('raw')->nullable();
            $table->tinyInteger('status')->default(0)->index()->comment('0 mới, 1 đã khớp, 2 cần đối soát, 3 bỏ qua');
            $table->string('match_note', 500)->nullable();
            $table->integer('agreement_id')->unsigned()->nullable()->index();
            $table->integer('tmp_payment_id')->unsigned()->nullable()->index();
            $table->integer('handler_id')->unsigned()->nullable()->index();
            $table->timestamps();
        });

        Schema::table('tmp_payments', function (Blueprint $table) {
            $table->string('source', 20)->default('manual')->after('type');
            $table->integer('bank_transaction_id')->unsigned()->nullable()->index()->after('source');
        });
    }

    public function down()
    {
        Schema::table('tmp_payments', function (Blueprint $table) {
            $table->dropColumn(['source', 'bank_transaction_id']);
        });
        Schema::dropIfExists('bank_transactions');
        Schema::dropIfExists('agreement_payment_links');
        Schema::dropIfExists('bank_accounts');
    }
}
