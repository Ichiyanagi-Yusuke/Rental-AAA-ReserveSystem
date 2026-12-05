# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## 開発方針・決定事項（オーナー確認済み）

このリポジトリはスノーボードレンタル店「レンタルトリプルエー」の予約システムです。以下は業務側と合意した方針で、コードを変更する際はこちらを優先してください。

### 予約の運用ルール
- **電話キャンセルは削除しない**: 電話で受けたキャンセルも予約データを削除（soft delete含む）せず、キャンセルフラグで管理する方針。キャンセル履歴を残し、集計から除外できるようにする。現状は専用のキャンセルフラグは無く、Web経由の `is_cancel_needs_confirmation` のみ存在（要実装）。
- **予約連番（`build_number`）はスタッフ画面の新規予約でも採番する**: 来店日ごとの連番で、来店時に伝票を素早く探すために使う。顧客画面（`ClientReservationController`）は採番済みだが、スタッフ画面で実際に使われている `ReservationController::store()` は採番していない（設計ミス）。採番ロジックは未使用の `complete()` 側にあるので、それを `store()` に寄せるのが修正方針。

### 電話予約（スタッフ画面からの新規予約）
- 電話で受けた予約は、スタッフがスタッフ画面の新規予約から登録する。
- **お客様のメールアドレス必須を解消したい**: 電話予約ではメールアドレスを聞けない場合があるため。現状は `ReservationController::storeHeader()` のバリデーションで `email` が `required`、`reservations.email` カラムも NOT NULL。任意入力にする場合は、メール送信処理（予約確認・編集/キャンセル用リンク）がメール無しでも動くよう合わせて対応する。

### 伝票（PDF）
- **合計金額は意図的に非表示**: 2日レンタル時の金額計算に不具合があるため、伝票では合計金額を出していない（e-Rental連携分のみ表示）。計算を直すまで表示を戻さないこと。
- **「Model No」欄は将来の在庫管理用**: 現在は値を入れておらず未使用。消さずに残す。

### 在庫管理
- 在庫管理は未実装。ギアのマスターは「モデル」と「長さ（サイズ）」のみ持つ。`GearItem` の `is_stock_managed` / `stock_qty` は将来用で、業務では使っていない。

### 料金ルール（2026-12-05 会議で決定）
- **小物は500円、ヘルメットは1000円の固定料金**。割引の対象外。レンタル料に応じて無料で出すなどはスタッフの裁量（システムでは扱わない）。
- **連日レンタルの料金**: 2日目以降は1日あたり「1日目基本料金 − 500円」。合計 = `1日目基本料金 ＋（1日目基本料金 − 500）×（レンタル日数 − 1）`。1日目基本料金は飛び込みなら基本料金、予約なら予約割の料金。
  - 例: 基本料金4000円・予約割3500円のメニューで2日レンタルした場合、飛び込みは 4000 + 3500 = 7500円、予約は 3500 + 3000 = 6500円。3日・4日は2日目の価格を1日ずつ足していく（予約の3日なら 3500 + 3000 × 2 = 9500円）。
  - 2日レンタルの計算不具合（伝票の合計金額非表示）を直す際はこのルールに合わせる。
- **料金の正はメニューマスタ**: 料金表はマスタを修正し、公開側の料金ページ（`/pricing`、現在は画面に直書き）をマスタに紐付ける方向。
- **キャンセル料の表記**: 表向きは「キャンセル料をいただく」扱いにする（少人数は連絡時に支払い不要と伝え、大人数の場合はいただく）。料金ページの記載は残し、予約完了メールなど他の文面をこれに合わせる。
- **車のチェーン**は物販（小物販売と同じ系統、積雪がひどい時に販売、レンタルなし）。値上げが確定している。
- 学生向けに3000円の学生セット（レンタルライト）がある。メンズデー（平日のいずれか、セット−1000円、子供も対象）や全員半額デーなどのキャンペーンを増やす方針で、割引デーを設定できる仕組みが今後必要になる見込み。

### メニュー・予約フォーム（2026-12-05 会議で決定）
- **Step On はセットメニューとして扱う**: Step On はカスタム（Burton Custom）とハイグレードセットのみ取り扱い、Step On を組み込んだセットを新しいメニューとして作る。現状の予約画面の「Step On利用」チェックボックス（`is_step_on`）はこの方針に合わせて見直す。
- **カスタム（Burton Custom）は長さを指定して予約してもらう**（在庫切れ対策）。Jr は在庫を増やしたため長さ指定は不要。
- **顧客管理**: 常連客・こだわりの強いお客様を把握できるようにする。ニックネームでの登録を可能にし、こだわり（板の指定など）を予約に差し込めるようにする。
- **海外在住の外国人のレンタル**: 宿泊先・パスポート番号・WhatsApp の連絡先を記録する（日本在住の方は不要）。パスポート番号は個人情報なので、表示範囲と保存期間に注意する。

### 営業カレンダー（2026-12-05 会議で決定）
- シーズンは**11月始まり**で切り替える。スタッフが10月末までに当シーズンのカレンダーをメンテする。
- 営業カレンダーに一括自動設定ボタンを付け、公開側（予約フォームの日付上限 `max="2026-04-30"`、`HomeController` の表示期間など、現在コードに固定）をカレンダーの設定に紐付ける。

### ドキュメントの置き場所
- 業務フロー図・要件・設計などの成果物ドキュメントはリポジトリではなく、Googleドライブ `MyDocuments/RentalAAA/500_システム化` 配下に置く（ASISは `510_ASIS業務可視化`）。図はdraw.ioでファイルとして残す。
- リポジトリに置くのはコードと、このCLAUDE.mdのような開発者向けメモのみ。

## Project Overview

This is a Laravel 12 rental reservation system for snow sports equipment (snowboards, skis, wear, gloves, goggles) at ski resorts. It features:

- **Dual reservation system**: Admin panel (staff) and public client portal (customers)
- **Master data management**: Resorts, business patterns/calendars, rental menus, gear items
- **Multi-step session-based forms**: Progressive disclosure with validation at each step
- **PDF generation**: Rental slips and booking confirmations with Japanese font support
- **Role-based access control**: Admin/manager vs regular users

## Development Commands

```bash
# Setup (first time)
composer setup

# Development (runs server + queue + logs + vite concurrently)
composer dev

# Run tests
composer test

# Code formatting (Laravel Pint)
./vendor/bin/pint

# Database migrations
php artisan migrate

# Seed database
php artisan db:seed

# Clear all caches
php artisan config:clear && php artisan cache:clear && php artisan view:clear
```

## Architecture Overview

### Dual Reservation System

**AdminReservation** (`ReservationController`):
- Requires authentication + role-based access
- Tracks `created_by`, `updated_by` user IDs
- Full CRUD with edit capability
- Multi-step flow: Header → Details → Confirm → Store

**ClientReservation** (`ClientReservationController`):
- Public-facing (no auth required)
- Starts with terms agreement step
- Same validation but different field names (`reserve_date` vs `visit_date`, `tel` vs `phone`)
- No tracking of creator (stores NULL)
- Multi-step flow: Agree → Header → Detail → Confirm → Store → Success/Error

**ClientReservationEdit** (`ClientReservationEditController`):
- Token-based authentication (no user account needed)
- Verifies reservation ownership via phone number + date
- Supports editing existing reservations
- Changes marked with `is_needs_confirmation=true` for staff approval

**ClientReservationCancel** (`ClientReservationCancelController`):
- Token-based cancellation workflow
- Verifies ownership before allowing cancellation
- Sets `is_cancel_needs_confirmation=true` for staff approval
- Prevents cancellation past certain date thresholds

### Session-Based Multi-Step Forms

Both reservation flows use session storage to persist data across steps:

```php
// Admin uses:
session('reservation.header')
session('reservation.details')

// Client uses:
session('client_reservation.agreed')
session('client_reservation.header')
session('client_reservation.details')
```

**Important patterns**:
- Controllers validate → normalize → store in session at each step
- Forms repopulate from `old()` on validation errors
- Booleans normalized using `!empty()` pattern
- Session cleared only after successful DB save
- Detail page allows "add user" action to add multiple guests before confirmation

### Model Relationships

```
Reservation (代表者情報)
├── hasMany: ReservationDetail (利用者明細)
├── belongsTo: Resort
└── belongsTo: User (created_by, updated_by, printed_by)

ReservationDetail (利用者情報)
├── belongsTo: Reservation
├── belongsTo: RentalMenu (gear_plan_id) - メインギア
├── belongsTo: RentalMenu (wear_plan_id) - ウェア
├── belongsTo: RentalMenu (glove_plan_id) - グローブ
└── belongsTo: RentalMenu (goggles_plan_id) - ゴーグル

RentalMenu
├── belongsTo: RentalMenuCategory
├── hasMany: RentalMenuComponent
└── belongsToMany: GearItem (through RentalMenuComponent)

BusinessCalendar (営業カレンダー)
└── belongsTo: BusinessPattern
```

**Critical fields**:
- `Reservation.token`: UUID auto-generated on creation (used for public edit/cancel links)
- `Reservation.build_number`: Sequence per day for unique identification
- `Reservation.is_needs_confirmation`: Boolean flag for pending staff approval of edits
- `Reservation.is_cancel_needs_confirmation`: Boolean flag for pending staff approval of cancellations
- `RentalMenu.is_junior`: 0=adult, 1=child (key for menu switching)
- `RentalMenu.menu_type`: 'base'=main items, 'option'=add-ons
- `ReservationDetail.group_sequence`: Order within reservation (1, 2, 3...)
- `BusinessCalendar.date`: Unique per day, links to BusinessPattern for hours

### Business Calendar Validation

All reservations validate against the business calendar:

1. Check if date exists in `BusinessCalendar` table
2. Verify linked `BusinessPattern` has `is_open=true`
3. Validate `reserve_time` is within `open_time` to `close_time`
4. Prevent duplicates: same phone + same date (uses `whereDate` + `exists()`)

**Important**: The duplicate check auto-excludes soft-deleted records but won't catch previously deleted reservations for the same phone+date.

### Role-Based Access Control

```php
User.role values:
- 0 or 1 = Admin/Manager (master access)
- 2 or 'user' = Regular user (view only)
```

**Middleware**: `MasterRoleMiddleware` checks `in_array((int)$user->role, [0, 1], true)`

**Route protection**:
```php
// Public routes (no auth)
/reservation/agree, /reservation/header, etc.

// Auth required (view-only)
Route::middleware(['auth'])->group()
  → /reservations, /resorts

// Admin only (role 0,1)
Route::middleware(['auth', 'master.role'])->group()
  → Resort CRUD, BusinessPattern CRUD, RentalMenu CRUD, etc.
```

### Dynamic Menu System (Adult/Child Switching)

Forms load separate adult and child menu collections:

```php
// Main gear, wear, gloves, goggles all have adult/child versions
$gear_plans_adult = RentalMenu::where('is_active', true)
    ->where('menu_type', 'base')
    ->where('is_junior', 0)  // Adult
    ->orderBy('name')->get();

$gear_plans_child = RentalMenu::where('is_active', true)
    ->where('menu_type', 'base')
    ->where('is_junior', 1)  // Child
    ->orderBy('name')->get();
```

**In views**: JavaScript toggles visibility based on "Jr" checkbox (中学生以下)
- When checked: hide adult options, show child options
- When unchecked: show adult options, hide child options
- Step On checkbox shows only when snowboard category is selected

**Category matching**: Uses hardcoded category names in controllers:
```php
$categoryMap = RentalMenuCategory::whereIn('name', [
    'スノーボード', 'スキー', 'ウェア', 'グローブ', 'ゴーグル'
])->pluck('id', 'name');
```
⚠️ **Warning**: Changing category names in DB will break menu loading.

### PDF Generation

Uses `barryvdh/laravel-dompdf` with Japanese font support.

**Single reservation PDF**:
```php
Route::get('/reservations/{reservation}/pdf', [ReservationController::class, 'downloadPdf']);
```

**Batch printing**:
```php
Route::get('/reservation-prints', [ReservationController::class, 'printForm']);
Route::post('/reservation-prints', [ReservationController::class, 'printExecute']);
```

**Implementation**:
- Tracks `printed_at` and `printed_user_id` on generation
- Batch printing queries unprinted reservations (`whereNull('printed_at')`)
- Loads Japanese font from `storage/fonts/ipaexg.ttf`
- PDF views in `resources/views/reservations/pdf.blade.php`

### Token-Based Public Access

Client reservations use UUID tokens for secure public access without authentication:

**Pattern**:
```php
// Token auto-generated on reservation creation
$reservation->token = Str::uuid();

// Public edit URL: /reservation/edit/{token}
// Public cancel URL: /reservation/cancel/{token}
```

**Verification workflow**:
1. User receives token via email after booking
2. Accesses edit/cancel page via token link
3. Verifies ownership by entering phone number + reservation date
4. Makes changes, which are marked for staff approval
5. Staff reviews and approves via dashboard

**Security**:
- Token is UUID (not sequential or guessable)
- Requires phone + date match for verification
- Changes flagged for manual approval before taking effect

## Important Patterns and Conventions

### Validation Error Display

Use `ValidationException::withMessages()` instead of `back()->withErrors()` for proper error display:

```php
// ✓ Correct
throw ValidationException::withMessages([
    'reserve_date' => '指定した日付は既にご予約いただいています。',
]);

// ✗ Incorrect (won't display in view)
return back()->withErrors([
    'reserve_date' => '指定した日付は既にご予約いただいています。',
]);
```

### Action-Based Form Routing

Detail forms use hidden action parameter to distinguish button clicks:

```php
// In controller
if ($request->input('action') === 'add_guest') {
    return redirect()->route('client.reservation.detail')
        ->with('status', '利用者情報を保存しました。続けて利用者を追加してください。');
}
return redirect()->route('client.reservation.confirm');

// In view (JavaScript)
function submitWithAction(actionType) {
    const actionInput = document.createElement('input');
    actionInput.type = 'hidden';
    actionInput.name = 'action';
    actionInput.value = actionType;
    form.appendChild(actionInput);
    form.submit();
}
```

### Boolean Field Normalization

Always use `!empty()` pattern for boolean conversion from form input:

```php
$normalizedDetails[] = [
    'jr'              => !empty($guest['jr']),
    'helmet'          => !empty($guest['helmet']),
    'is_step_on'      => !empty($guest['is_step_on']),
];
```

### Database Transactions

Always wrap multi-table inserts in transactions:

```php
DB::beginTransaction();
try {
    $reservation = Reservation::create([...]);

    foreach ($details as $detail) {
        ReservationDetail::create([
            'reservation_id' => $reservation->id,
            ...
        ]);
    }

    DB::commit();
    session()->forget('client_reservation.header');
    session()->forget('client_reservation.details');

    return redirect()->route('client.reservation.success');
} catch (\Exception $e) {
    DB::rollBack();
    return redirect()->route('client.reservation.error');
}
```

### Responsive Design Requirements

All client-facing views must be responsive:
- Mobile-first CSS approach
- Use media queries for desktop enhancements
- Hide/show elements based on screen size (`.hide-on-mobile`, `.hide-on-desktop`)
- Test on mobile devices (viewports 320px-768px)

## Known Gotchas

1. **Field Name Inconsistencies**:
   - Admin uses: `phone`, `visit_date`, `visit_time`
   - Client uses: `tel`, `reserve_date`, `reserve_time`
   - These map to same DB columns, be careful with session keys

2. **Category Name Dependency**:
   - Controllers match category names via `whereIn('name', [...])`
   - Changing category names breaks menu loading
   - Consider using category codes instead

3. **Soft Deletes**:
   - Most models use soft deletes
   - Duplicate checks with `exists()` auto-exclude soft-deleted
   - But won't prevent re-booking of previously deleted reservation

4. **Session Timeout**:
   - No explicit handling of session expiration mid-form
   - Users redirected to start but lose all input
   - Consider adding session age check

5. **Menu Type Filtering**:
   - Only `menu_type='base'` items load in detail forms
   - Options (`menu_type='option'`) are separate add-ons
   - Don't create base menus marked as option type

6. **Stance Field**:
   - Stored as string in DB ('レギュラー', 'グーフィー')
   - Form uses numeric IDs (1, 2)
   - Views use hardcoded array mapping

7. **Approval Workflow**:
   - Edits/cancels from public portal require staff approval
   - Dashboard shows pending confirmations
   - Approval routes: `/reservations/{id}/verify` and `/reservations/{id}/verify-cancel`
   - No notification system yet - staff must check dashboard regularly

## File Structure Highlights

```
app/Http/Controllers/
├── ReservationController.php              # Admin reservation CRUD
├── ClientReservationController.php        # Public reservation flow
├── ClientReservationEditController.php    # Token-based public editing
├── ClientReservationCancelController.php  # Token-based cancellation
├── BusinessCalendarController.php         # Calendar management
├── RentalMenuController.php               # Menu CRUD
├── DataAnalysisController.php             # Analytics and reporting
└── ...other master controllers

app/Models/
├── Reservation.php
├── ReservationDetail.php
├── RentalMenu.php
├── RentalMenuComponent.php
├── GearItem.php
├── BusinessCalendar.php
└── BusinessPattern.php

resources/views/
├── reservations/                      # Admin views
│   ├── create_header.blade.php
│   ├── create_details.blade.php
│   ├── confirm.blade.php
│   └── pdf.blade.php
└── client/reservations/               # Client views
    ├── agree.blade.php
    ├── header.blade.php
    ├── detail.blade.php
    ├── confirm.blade.php
    ├── success.blade.php
    └── error.blade.php

routes/web.php                         # All route definitions
```

## Testing Checklist

When making changes, verify:

1. ✓ Session data persists across redirects
2. ✓ Validation errors display in correct fields
3. ✓ Business calendar validation blocks closed days
4. ✓ Duplicate phone+date prevention works
5. ✓ Adult/child menu switching functions
6. ✓ "Add user" button stays on detail page
7. ✓ "Confirm" button proceeds to confirmation
8. ✓ PDF generation includes Japanese characters
9. ✓ Soft-deleted records excluded from queries
10. ✓ Role middleware prevents unauthorized access
11. ✓ Responsive design works on mobile (320px-768px)
12. ✓ Step On checkbox shows only for snowboard selections
13. ✓ Token-based edit/cancel links work without authentication
14. ✓ Phone+date verification prevents unauthorized access
15. ✓ Changes flagged for approval appear in dashboard
16. ✓ Staff can approve/reject pending changes
