<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff module (staff list, attendance, advances, monthly salaries) - ADDITIVE ONLY.
 * Only new tables. Rollback drops only these tables.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('slug', 60);
            // Role given to the login account of staff of this type (e.g. waiter, rider)
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['shop_id', 'slug']);
        });

        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_type_id')->nullable()->constrained('staff_types')->nullOnDelete();
            // Login account (username + password) for the future staff / rider mobile app
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('father_name')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('cnic', 20)->nullable();
            $table->string('address')->nullable();
            $table->string('photo')->nullable();
            $table->date('joining_date')->nullable();
            $table->decimal('monthly_salary', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['shop_id', 'is_active']);
        });

        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 20); // present, absent, half_day, leave, off
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('source', 20)->default('admin'); // admin, app
            $table->string('notes')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_member_id', 'date']);
            $table->index(['shop_id', 'date']);
        });

        Schema::create('staff_payslips', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->string('period', 7); // YYYY-MM
            $table->decimal('basic_salary', 12, 2)->default(0);
            $table->unsignedSmallInteger('days_in_period')->default(0);
            $table->decimal('present_days', 6, 1)->default(0);
            $table->decimal('absent_days', 6, 1)->default(0);
            $table->decimal('half_days', 6, 1)->default(0);
            $table->decimal('leave_days', 6, 1)->default(0);
            $table->decimal('absent_deduction', 12, 2)->default(0);
            $table->decimal('advance_deduction', 12, 2)->default(0);
            $table->decimal('bonus', 12, 2)->default(0);
            $table->decimal('other_deduction', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('draft'); // draft, partial, paid, cancelled
            $table->json('settings_snapshot')->nullable();  // rules used to calculate this slip
            $table->text('notes')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['staff_member_id', 'period']);
            $table->index(['shop_id', 'period']);
        });

        Schema::create('staff_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('staff_member_id')->constrained('staff_members')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('date');
            $table->string('payment_method', 40)->default('cash');
            $table->string('notes')->nullable();
            // Set when this advance is deducted on a payslip
            $table->foreignId('payslip_id')->nullable()->constrained('staff_payslips')->nullOnDelete();
            $table->unsignedBigInteger('expense_id')->nullable();
            $table->foreignId('given_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['shop_id', 'staff_member_id']);
        });

        Schema::create('staff_salary_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payslip_id')->constrained('staff_payslips')->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('paid_on');
            $table->string('payment_method', 40)->default('cash');
            $table->string('reference', 100)->nullable();
            $table->string('notes')->nullable();
            $table->unsignedBigInteger('expense_id')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_salary_payments');
        Schema::dropIfExists('staff_advances');
        Schema::dropIfExists('staff_payslips');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('staff_members');
        Schema::dropIfExists('staff_types');
    }
};
