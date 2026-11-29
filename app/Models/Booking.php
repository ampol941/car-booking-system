<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Booking extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING => 'รออนุมัติ',
        self::STATUS_APPROVED => 'อนุมัติ',
        self::STATUS_REJECTED => 'ไม่อนุมัติ',
    ];

    /** หน่วยเบิก / ประเภทวิชา (ใช้เป็นดรอปดาวน์ "แผนกวิชา/ฝ่าย" แบบจัดกลุ่ม) */
    public const DEPARTMENTS = [
        '1. ฝ่ายบริหารทรัพยากร' => [
            'หน่วยเบิกฝ่ายบริหารทรัพยากร',
            'หน่วยเบิกงานบริหารงานทั่วไป',
            'หน่วยเบิกงานบริหารและพัฒนาทรัพยากรบุคคล',
            'หน่วยเบิกงานการเงิน',
            'หน่วยเบิกงานการบัญชี',
            'หน่วยเบิกงานพัสดุ',
            'หน่วยเบิกงานอาคารสถานที่',
            'หน่วยเบิกงานทะเบียน',
        ],
        '2. ฝ่ายยุทธศาสตร์และแผนงาน' => [
            'หน่วยเบิกฝ่ายยุทธศาสตร์และแผนงาน',
            'หน่วยเบิกงานพัฒนายุทธศาสตร์ แผนงานและงบประมาณ',
            'หน่วยเบิกงานมาตรฐานและการประกันคุณภาพการศึกษา',
            'หน่วยเบิกงานศูนย์ดิจิทัลและสื่อสารองค์กร',
            'หน่วยเบิกงานส่งเสริมการวิจัย นวัตกรรม และสิ่งประดิษฐ์',
            'หน่วยเบิกงานส่งเสริมธุรกิจและการเป็นผู้ประกอบการ',
            'หน่วยเบิกศูนย์บ่มเพาะการเป็นผู้ประกอบการอาชีวศึกษา',
            'หน่วยเบิกงานติดตามและประเมินผลการอาชีวศึกษา',
        ],
        '3. ฝ่ายกิจการนักเรียน นักศึกษา' => [
            'หน่วยเบิกฝ่ายกิจการนักเรียน นักศึกษา',
            'หน่วยเบิกงานกิจกรรมนักเรียน นักศึกษา',
            'หน่วยเบิกงานครูที่ปรึกษาและการแนะแนว',
            'หน่วยเบิกงานปกครองและความปลอดภัยนักเรียน นักศึกษา',
            'หน่วยเบิกงานสวัสดิการนักเรียน นักศึกษา',
            'หน่วยเบิกงานโครงการพิเศษและการบริการสังคม',
            'หน่วยเบิกงานสวนพฤกษศาสตร์โรงเรียน',
        ],
        '4. ฝ่ายวิชาการ' => [
            'หน่วยเบิกฝ่ายวิชาการ',
            'หน่วยเบิกงานพัฒนาหลักสูตรและการจัดการเรียนรู้',
            'หน่วยเบิกงานวัดผลและประเมินผล',
            'หน่วยเบิกงานอาชีวศึกษาระบบทวิภาคีและความร่วมมือ',
            'หน่วยเบิกงานวิทยบริการและเทคโนโลยีการศึกษา',
            'หน่วยเบิกงานการศึกษาพิเศษและความเสมอภาคทางการศึกษา',
            'หน่วยเบิกงานพัฒนาหลักสูตรสายเทคโนโลยีหรือสายปฏิบัติการ',
        ],
        '5. ประเภทวิชาอุตสาหกรรมดิจิทัลและเทคโนโลยีสารสนเทศ' => [
            'สาขาวิชาเทคโนโลยีธุรกิจดิจิทัล',
        ],
        '5. ประเภทวิชาพาณิชยกรรม/บริหารธุรกิจ' => [
            'สาขาวิชาการบัญชี',
            'สาขาวิชาการตลาด',
            'สาขาวิชาการจัดการธุรกิจค้าปลีก',
            'สาขาวิชาการจัดการสำนักงาน',
            'สาขาวิชาคอมพิวเตอร์ธุรกิจ',
        ],
        '5. ประเภทวิชาศิลปกรรม' => [
            'สาขาวิชาวิจิตรศิลป์',
            'สาขาวิชาการออกแบบ',
            'สาขาวิชาดิจิทัลกราฟิก',
            'สาขาวิชาคอมพิวเตอร์กราฟิก',
        ],
        '5. ประเภทวิชาอุตสาหกรรมสุขภาพและความงาม' => [
            'สาขาวิชาการจัดการดูแลผู้สูงอายุ',
        ],
        '5. สามัญสัมพันธ์' => [
            'แผนกวิชาสามัญ',
        ],
        '5. ประเภทวิชาคหกรรม' => [
            'สาขาวิชาคหกรรมศาสตร์',
            'สาขาวิชาอาหารและโภชนาการ',
            'สาขาวิชาแฟชั่นและสิ่งทอ',
            'สาขาวิชาเทคโนโลยีแฟชั่นและเครื่องแต่งกาย',
        ],
        '5. ประเภทวิชาอุตสาหกรรมท่องเที่ยว' => [
            'สาขาวิชาการโรงแรม',
            'สาขาวิชาการท่องเที่ยว',
        ],
    ];

    /** รายชื่อหน่วยงานทั้งหมดแบบแบน (ใช้ตรวจสอบค่าที่ส่งมา) */
    public static function departmentList(): array
    {
        return array_merge(...array_values(self::DEPARTMENTS));
    }

    protected $fillable = [
        'booking_code', 'user_id', 'requester_name', 'department', 'phone',
        'purpose', 'destination', 'travel_date', 'depart_time', 'return_date',
        'return_time', 'passengers', 'note', 'status', 'vehicle_id', 'driver_id',
        'admin_note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'travel_date' => 'date',
            'return_date' => 'date',
            'reviewed_at' => 'datetime',
            'passengers' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Booking $booking) {
            if (empty($booking->booking_code)) {
                $booking->booking_code = self::generateCode();
            }
        });
    }

    /**
     * รหัสการจองรูปแบบ ปี(ค.ศ.)+เดือน+ลำดับ 2 หลัก เช่น 20251101, 20251102 ...
     */
    public static function generateCode(?CarbonInterface $date = null): string
    {
        $prefix = ($date ?? now())->format('Ym');

        return DB::transaction(function () use ($prefix) {
            $last = self::where('booking_code', 'like', $prefix.'%')
                ->orderByRaw('LENGTH(booking_code) DESC')
                ->orderByDesc('booking_code')
                ->value('booking_code');

            $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

            return $prefix.str_pad((string) $next, 2, '0', STR_PAD_LEFT);
        });
    }

    // ---------- Relations ----------
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    // ---------- Scopes ----------
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $like = "%{$term}%";
            $q->where('booking_code', 'like', $like)
                ->orWhere('requester_name', 'like', $like)
                ->orWhere('department', 'like', $like)
                ->orWhere('destination', 'like', $like)
                ->orWhere('purpose', 'like', $like)
                ->orWhere('phone', 'like', $like);
        });
    }

    /** การจองที่มีการเดินทางในวันที่กำหนด (รวมทริปหลายวัน: วันไป <= d <= วันกลับ) */
    public function scopeOnDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('travel_date', '<=', $date)
            ->whereRaw('date(COALESCE(return_date, travel_date)) >= ?', [$date]);
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return array_key_exists((string) $status, self::STATUSES)
            ? $query->where('status', $status)
            : $query;
    }

    // ---------- Helpers ----------
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public static function thaiDate(?CarbonInterface $date, bool $short = false): string
    {
        if (! $date) {
            return '-';
        }
        $months = $short
            ? ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.']
            : ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

        return $date->day.' '.$months[$date->month].' '.($date->year + 543);
    }

    public function travelDateLabel(bool $short = false): string
    {
        return self::thaiDate($this->travel_date, $short);
    }

    public function departTimeLabel(): string
    {
        return $this->depart_time ? substr($this->depart_time, 0, 5).' น.' : '-';
    }

    public function returnLabel(bool $short = false): string
    {
        if (! $this->return_date && ! $this->return_time) {
            return '-';
        }
        $date = $this->return_date ? self::thaiDate($this->return_date, $short) : '';
        $time = $this->return_time ? substr($this->return_time, 0, 5).' น.' : '';

        return trim("{$date} {$time}");
    }
}
