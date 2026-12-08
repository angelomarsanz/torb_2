<?php

namespace App\Http\Controllers;

use Auth, Session, DateTime, Common;
use Illuminate\Http\Request;
use App\Http\Controllers\EmailController;
use App\Models\{
    Bank,
    BankDate,
    Payouts,
    Currency,
    Country,
    Settings,
    Payment,
    Photo,
    Withdraw,
    Messages,
    Wallet,
    Properties,
    Bookings,
    PaymentMethods,
    BookingDetails,
    PropertyDates,
    PropertyPrice,
};
use Modules\Gateway\Entities\GatewayModule;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{

    public function index(Request $request)
    {
        $data['gateways'] = (new GatewayModule)->payableGateways();

        if ($request->isMethod('post')) {
            Session::put('payment_property_id', $request->id);
            Session::put('payment_checkin', $request->checkin);
            Session::put('payment_checkout', $request->checkout);
            Session::put('payment_number_of_guests', $request->number_of_guests);
            Session::put('payment_booking_type', $request->booking_type);
            Session::put('payment_booking_status', $request->booking_status);
            Session::put('payment_booking_id', $request->booking_id);

            $id               = Session::get('payment_property_id');
            $checkin          = Session::get('payment_checkin');
            $checkout         = Session::get('payment_checkout');
            $number_of_guests = Session::get('payment_number_of_guests');
            $booking_type     = Session::get('payment_booking_type');
            $booking_status   = Session::get('payment_booking_status');
            $booking_id       = Session::get('payment_booking_id');

        } else {
            $id               = Session::get('payment_property_id');
            $number_of_guests = Session::get('payment_number_of_guests');
            $checkin          = Session::get('payment_checkin');
            $checkout         = Session::get('payment_checkout');
            $booking_type     = Session::get('payment_booking_type');
            $booking_status   = Session::get('payment_booking_status');
        }

        if ( !$request->isMethod('post') && ! $checkin) {
            $property = Properties::find($request->id);
            if ($property && $property->slug) {
                return redirect()->route('property.single', ['slug' => $property->slug]);
            }
            return redirect()->to('properties/' . $request->id);
        }

        $data['result']           = Properties::find($id);
        $data['property_id']      = $id;
        $data['number_of_guests'] = $number_of_guests;
        $data['booking_type']     = $booking_type;
        $data['checkin']          = setDateForDb($checkin);
        $data['checkout']         = setDateForDb($checkout);
        $data['status']           = $booking_status ?? "";
        $data['booking_id']       = $booking_id ?? "";

        $from                     = new DateTime(setDateForDb($checkin));
        $to                       = new DateTime(setDateForDb($checkout));
        $data['nights']           = $to->diff($from)->format("%a");

        $data['price_list']    = json_decode(Common::getPrice($data['property_id'], $data['checkin'], $data['checkout'], $data['number_of_guests']));
        Session::put('payment_price_list', $data['price_list']);

        if (((isset($data['price_list']->status) && ! empty($data['price_list']->status)) ? $data['price_list']->status : '') == 'Not available') {
            Common::one_time_message('success', __('Porperty does not available'));
            if ($data['result'] && $data['result']->slug) {
                return redirect()->route('property.single', ['slug' => $data['result']->slug]);
            }
            return redirect()->to('properties/' . $id);
        }

        $data['currencyDefault']  = $currencyDefault = Currency::getAll()->firstWhere('default',1);

        $data['price_eur']        = numberFormat(Common::convert_currency($data['result']->property_price->code, $currencyDefault->code, $data['price_list']->total),2);
        $data['price_rate']       = Common::currency_rate($data['result']->property_price->currency_code, Common::getCurrentCurrencycode());
        $data['country']          = Country::getAll()->pluck('name', 'short_name');
        $data['title']            = __('Pay for your reservation');
        $data['currentCurrency'] = Common::getCurrentCurrency();

        return view('payment.payment', $data);
    }


    public function createBooking(Request $request)
    {

        $currencyDefault    = Currency::getAll()->where('default', 1)->first();
        $price_list         = json_decode(Common::getPrice($request->property_id, $request->checkin, $request->checkout, $request->number_of_guests));
        $amount             = round(Common::convert_currency($request->currency, $currencyDefault->code, $price_list->total),2);
        
        $country            = $request->payment_country;
        $message_to_host    = $request->message_to_host;
       

        Session::put('amount', $amount);
        Session::put('payment_method', $request->payment_method);
        Session::put('payment_booking_type', $request->booking_type);
        Session::put('payment_country', $country);
        Session::put('message_to_host_' . Auth::user()->id, $message_to_host);

        Session::save();

        if ($request->payment_method) { 
          return redirect()->route('gateway.pay', ['gateway' => $request->payment_method]);
        } else {
            
                $data = [
                    'property_id'      => $request->property_id,
                    'checkin'          => $request->checkin,
                    'checkout'         => $request->checkout,
                    'number_of_guests' => $request->number_of_guests,
                    'transaction_id'   => '',
                    'price_list'       => $price_list,
                    'paymode'          => '',
                    'payment_alias'    => '',
                    'first_name'       => $request->first_name,
                    'last_name'        => $request->last_name,
                    'postal_code'      => '',
                    'country'          => '',
                    'message_to_host'  => $message_to_host
                ];
    
                $msg = explode('||', $this->store($data));
                $code = $msg[0];
                $errorMessage = $msg[1];
                // Message removed - the booking/requested page already displays this information
                return redirect()->to('booking/requested?code=' . $code);

        }    
    }

    public function getDataForBooking() {
        $data['id'] = $id         = Session::get('payment_property_id');
        $data['result']           = Properties::find($id);
        $data['property_id']      = $id;

        $checkin                  = Session::get('payment_checkin');
        $checkout                 = Session::get('payment_checkout');
        $number_of_guests         = Session::get('payment_number_of_guests');
        $booking_type             = Session::get('payment_booking_type');

        $data['checkin']          = setDateForDb($checkin);
        $data['checkout']         = setDateForDb($checkout);
        $data['number_of_guests'] = $number_of_guests;
        $data['booking_type']     = $booking_type;

        $from                     = new DateTime(setDateForDb($checkin));
        $to                       = new DateTime(setDateForDb($checkout));

        $data['nights']           = $to->diff($from)->format("%a");

        $data['price_list']       = json_decode(Common::getPrice($data['property_id'], $data['checkin'], $data['checkout'], $data['number_of_guests']));

        $data['currencyDefault']  = $currencyDefault = Currency::getAll()->where('default', 1)->first();

        $data['price_eur']        = Common::convert_currency($data['result']->property_price->default_code, $currencyDefault->code, $data['price_list']->total);

        $data['price_rate']       = Common::currency_rate( $currencyDefault->code, Common::getCurrentCurrencyCode());
        $data['symbol']           = Common::getCurrentCurrencySymbol();
        $data['code']             = Common::getCurrentCurrencyCode();
        $data['title']            = __('Pay for your reservation');
        return $data;
    }

    public function store($data)
    {
        $currencyDefault = Currency::getAll()->where('default', 1)->first();
        $booking = new Bookings;
        $booking->property_id       = $data['property_id'];
        $booking->host_id           = properties::find($data['property_id'])->host_id;
        $booking->user_id           = Auth::user()->id;
        $booking->start_date        = setDateForDb($data['checkin']);
        $checkinDate                = onlyFormat($booking->start_date);
        $booking->end_date          = setDateForDb($data['checkout']);
        $booking->guest             = $data['number_of_guests'];
        $booking->attachment        = $data['attachment'] ?? null;
        $booking->bank_id           = $data['bank_id'] ?? null;
        $booking->note              = $data['note'] ?? null;
        $booking->bank_id           = $data['bank_id'] ?? null;
        $booking->total_night       = $data['price_list']->total_nights;
        $booking->per_night         = Common::convert_currency('', $currencyDefault->code, $data['price_list']->property_price);

        $booking->custom_price_dates= isset($data['price_list']->different_price_dates_default_curr) ? json_encode($data['price_list']->different_price_dates_default_curr) : null ;

        $booking->base_price        = Common::convert_currency('', $currencyDefault->code, $data['price_list']->subtotal);
        $booking->cleaning_charge   = Common::convert_currency('', $currencyDefault->code, $data['price_list']->cleaning_fee);
        $booking->guest_charge      = Common::convert_currency('', $currencyDefault->code, $data['price_list']->additional_guest);
        $booking->iva_tax           = Common::convert_currency('', $currencyDefault->code, $data['price_list']->iva_tax);
        $booking->accomodation_tax  = Common::convert_currency('', $currencyDefault->code, $data['price_list']->accomodation_tax);
        $booking->security_money    = Common::convert_currency('', $currencyDefault->code, $data['price_list']->security_fee);
        $booking->service_charge    = Common::convert_currency('', $currencyDefault->code, $data['price_list']->service_fee);
        $booking->host_fee          = Common::convert_currency('', $currencyDefault->code, $data['price_list']->host_fee);
        $booking->total             = Common::convert_currency('', $currencyDefault->code, $data['price_list']->total);

        $booking->currency_code     = $currencyDefault->code;
        $booking->transaction_id    = $data['transaction_id'] ?? " ";
        $booking->payment_method_id = $data['payment_method_id'] ?? " ";
        $booking->cancellation      = Properties::find($data['property_id'])->cancellation;

        // INICIO PLUGIN REDA: cualquier pago de confirmación manual (module.json "offline": true) queda
        // pendiente de aprobación administrativa; antes solo se reconocía el alias 'directbanktransfer'.
        if (isOfflineGateway($data['payment_alias'])) {
        // FIN PLUGIN REDA
            $data['paymode']        = 'Bank';
            $booking->status        = 'Pending';
        } else {
            $booking->status        = (Session::get('payment_booking_type') == 'instant') ? 'Accepted' : 'Pending';
        }

        $booking->booking_type      = Session::get('payment_booking_type');

        foreach ($data['price_list']->date_with_price as $key => $value) {
            $allData[$key]['price'] = Common::convert_currency('', $currencyDefault->code, $value->original_price);
            $allData[$key]['date']  = setDateForDb($value->date);
        }

       $booking->date_with_price    = json_encode($allData);



        if ($booking->booking_type == "instant" && $data['paymode'] <> 'Bank') {
            $this->addBookingPaymentInHostWallet($booking);
        }
        $booking->save();

        if ($data['paymode'] == 'Credit Card') {
            $booking_details['first_name']   = $data['first_name'];
            $booking_details['last_name ']   = $data['last_name'];
            $booking_details['postal_code']  = $data['postal_code'];
        }

        $booking_details['country']          = $data['country'];

        foreach ($booking_details as $key => $value) {
            $booking_details = new BookingDetails;
            $booking_details->booking_id = $booking->id;
            $booking_details->field = $key;
            $booking_details->value = $value;
            $booking_details->save();
        }

        do {
            $code = Common::randomCode(6);
            $check_code = Bookings::where('code', $code)->get();
        } while (empty($check_code));

        $booking_code = Bookings::find($booking->id);

        $booking_code->code = $code;

        if ($booking->booking_type == "instant") {
            $dates = [];
            $propertyCurrencyCode = PropertyPrice::firstWhere('property_id', $data['property_id'])->currency_code;
            foreach ($data['price_list']->date_with_price as $dp) {
                $tmp_date = setDateForDb($dp->date);
                $property_data = [
                    'property_id' => $data['property_id'],
                    'status'      => 'Not available',
                    'price'       => Common::convert_currency($data['price_list']->currency, $propertyCurrencyCode, $dp->original_price),
                    'date'        => $tmp_date
                ];

                PropertyDates::updateOrCreate(['property_id' => $data['property_id'], 'date' => $tmp_date], $property_data);
                if ($data['paymode'] == 'Bank') {
                    array_push($dates, ['booking_id'=> $booking->id, 'date' => $tmp_date ]);
                }
            }

            if ($data['paymode'] == 'Bank'  && count($dates) > 0) {
                // INICIO PLUGIN REDA: inserción única y sin duplicados (ver registerBankDates()).
                $this->registerBankDates($booking->id, $dates);
                // FIN PLUGIN REDA
            }
        }

        $booking_code->save();


        if ($booking->status == 'Accepted') {
            $payouts = new Payouts;
            $payouts->booking_id     = $booking->id;
            $payouts->user_id        = $booking->host_id;
            $payouts->property_id    = $booking->property_id;
            $payouts->user_type      = 'host';
            $payouts->amount         = $booking->original_host_payout;
            $payouts->penalty_amount = 0;
            $payouts->currency_code  = $booking->currency_code;
            $payouts->status         = 'Future';
            $payouts->save();
        }

        $message = new Messages;
        $message->property_id    = $data['property_id'];
        $message->booking_id     = $booking->id;
        $message->sender_id      = $booking->user_id;
        $message->receiver_id    = $booking->host_id;
        $message->message        = isset($data['message_to_host']) ? $data['message_to_host'] : '';
        $message->type_id        = 4;
        $message->read           = 0;
        $message->save();

        $errorMessage = '';
        try {

            $email_controller = new EmailController;
            $email_controller->booking($booking->id, $checkinDate);
            $email_controller->booking_user($booking->id, $checkinDate);

            if ($booking->booking_type == "instant" || $data['paymode'] == 'Bank') {
                $email_controller->bankAdminNotify($booking->id, $checkinDate);
            }


        } catch (\Exception $e) {
            $errorMessage = __('Email was not sent due to :x', ['x' => __($e->getMessage())]);
        }

        if ($booking->status =='Accepted') {
            $companyName = Settings::getAll()->where('type', 'general')->where('name', 'name')->first()->value;
            $instantBookingConfirm = __(':x : Your booking is confirmed from :y to :z', ['x' => $companyName,'y' => $booking->start_date, 'z' => $booking->end_date ]);
            $instantBookingPaymentConfirm =__(':x Your payment is completed for :y', ['x' => $companyName,'y' => $booking?->properties?->name]);
            
            if ( !empty(Auth::user()->formatted_phone )) {
                $smsBookingConfirm = twilioSendSms(Auth::user()->formatted_phone, $instantBookingConfirm);
                $smsPaymentConfirm = twilioSendSms(Auth::user()->formatted_phone, $instantBookingPaymentConfirm);
                if (!$smsBookingConfirm || !$smsPaymentConfirm ) {
                    Log::warning('SMS sent failed but process continued', ['phone' => Auth::user()->formatted_phone]);
                }
            }

        } else {
            if ( !empty(Auth::user()->formatted_phone )) {
                $smsBookingConfirm = twilioSendSms(Auth::user()->formatted_phone, __('Your booking is initiated, Wait for confirmation'));
                if (!$smsBookingConfirm ) {
                    Log::warning('SMS sent failed but process continued', ['phone' => Auth::user()->formatted_phone]);
                }
            }

        }

        Session::forget('payment_property_id');
        Session::forget('payment_checkin');
        Session::forget('payment_checkout');
        Session::forget('payment_number_of_guests');
        Session::forget('payment_booking_type');

        clearCache('.calc.property_price');
        return $code . '||' . $errorMessage;
    }

    public function update($data)   {
        $code = Common::randomCode(6);
        $booking                    = Bookings::find($data['booking_id']);
        $booking->transaction_id    = $data['transaction_id'] ?? ' ';
        $booking->payment_method_id = $data['payment_method_id'] ?? ' ';
        $booking->code              = $code;
        $booking->attachment        = $data['attachment'] ?? null;
        $booking->bank_id           = $data['bank_id'] ?? null;
        $booking->note              = $data['note'] ?? null;
        $booking->status            = 'Accepted';

        // INICIO PLUGIN REDA: reconoce cualquier pago de confirmación manual (ver store()).
        if (isOfflineGateway($data['payment_alias'])) {
        // FIN PLUGIN REDA
            $data['paymode']        = 'Bank';
            $booking->status        = 'Processing';
        }
        
        $booking->save();

        $errorMessage = '';
        try {

            $email_controller = new EmailController;
            $email_controller->booking($booking->id, $data['checkin'], $data['paymode'] == 'Bank');
            $email_controller->booking_user($booking->id, $data['checkin']);

            // INICIO PLUGIN REDA: todo pago manual notifica al administrador, sea la reserva instantánea o no.
            if ($data['paymode'] == 'Bank') {
                $email_controller->bankAdminNotify($booking->id, $data['checkin']);
            }
            // FIN PLUGIN REDA

        } catch (\Exception $e) {
            $errorMessage = __('Email was not sent due to :x', ['x' => __($e->getMessage())]);
        }

        if ($data['paymode'] <> 'Bank') {
            $this->addBookingPaymentInHostWallet($booking);
        }

        $dates = [];
        $propertyCurrencyCode = PropertyPrice::firstWhere('property_id', $data['property_id'])->currency_code;
        foreach ($data['price_list']->date_with_price as $dp) {
            $tmp_date = setDateForDb($dp->date);

            $property_data = [
                'property_id' => $data['property_id'],
                'status'      => 'Not available',
                'price'       => Common::convert_currency($data['price_list']->currency, $propertyCurrencyCode, $dp->original_price),
                'date'        => $tmp_date,
            ];

            PropertyDates::updateOrCreate(['property_id' => $booking->property_id, 'date' => $tmp_date], $property_data);
            if ($data['paymode'] == 'Bank') {
                array_push($dates, ['booking_id'=> $booking->id, 'date' => $tmp_date ]);
            }
        }

        // INICIO PLUGIN REDA: antes se insertaba dentro del bucle y se generaban filas duplicadas en bank_dates.
        if ($data['paymode'] == 'Bank' && count($dates) > 0) {
            $this->registerBankDates($booking->id, $dates);
        }
        // FIN PLUGIN REDA

        if (!$data['paymode'] == 'Bank') {
            Payouts::updateOrCreate(
                [
                    'booking_id'    => $booking->id,
                    'user_type'     => 'host',
                ],
                [
                    'user_id'       => $booking->host_id,
                    'property_id'   => $booking->property_id,
                    'amount'        => $booking->original_host_payout,
                    'currency_code' => $booking->currency_code,
                    'status'        => 'Future',
                ]);
        }

        $message = new Messages;
        $message->property_id    = $data['property_id'];
        $message->booking_id     = $booking->id;
        $message->sender_id      = $booking->user_id;
        $message->receiver_id    = $booking->host_id;
        $message->message        = isset($data['message_to_host']) ? $data['message_to_host'] : '';
        $message->type_id        = 4;
        $message->read           = 0;
        $message->save();

        // INICIO PLUGIN REDA: el filtro usaba `id` (clave de otra fila) en lugar de `booking_id`, y pisaba cualquier campo.
        BookingDetails::where(['booking_id' => $data['booking_id'], 'field' => 'country'])->update(['value' => $data['country']]);
        // FIN PLUGIN REDA


        $companyName = Settings::getAll()->where('type', 'general')->where('name', 'name')->first()->value;
        $instantBookingConfirm = __(':x : Your booking is confirmed from :y to :z', ['x' => $companyName,'y' => $booking->start_date, 'z' => $booking->end_date ]);
        $instantBookingPaymentConfirm =__(':x Your payment is completed for :y', ['x' => $companyName,'y' => $booking?->properties?->name]);

        if ($data['paymode'] == 'Bank') {
            
            $instantBookingConfirm = __(':x : Your booking is confirmed from :y to :z . Admin will approve the booking very soon', ['x' => $companyName,'y' => $booking->start_date, 'z' => $booking->end_date ]);
            $instantBookingPaymentConfirm =__(':x Your payment is completed for :y . Admin will approve the booking very soon', ['x' => $companyName,'y' => $booking?->properties?->name]);
            
        }

        if ( !empty(Auth::user()->formatted_phone )) {
            $smsBookingConfirm = twilioSendSms(Auth::user()->formatted_phone, $instantBookingConfirm);
            $smsPaymentConfirm = twilioSendSms(Auth::user()->formatted_phone, $instantBookingPaymentConfirm);
            if (!$smsBookingConfirm || !$smsPaymentConfirm ) {
                Log::warning('SMS sent failed but process continued', ['phone' => Auth::user()->formatted_phone]);
            }
        }

        Session::forget('payment_property_id');
        Session::forget('payment_checkin');
        Session::forget('payment_checkout');
        Session::forget('payment_number_of_guests');
        Session::forget('payment_booking_type');
        Session::forget('payment_booking_status');
        Session::forget('payment_booking_id');

        clearCache('.calc.property_price');
        return $code . '||' . $errorMessage;

    }

    public function withdraws(Request $request)
    {
        $photos = Photo::where('user_id', \Auth::user()->id)->get();
        $photo_ids = [];
        foreach ($photos as $key => $value) {
            $photo_ids[] = $value->id;
        }
        $payment_sum = Payment::whereIn('photo_id', $photo_ids)->sum('amount');
        $withdraw_sum = Withdraw::where('user_id', Auth::user()->id)->sum('amount');
        $data['total'] = $total = $payment_sum - $withdraw_sum;
        if ($request->isMethod('post')) {
            if ($total >= $request->amount) {
                $withdraw = new Withdraw;
                $withdraw->user_id = Auth::user()->id;
                $withdraw->amount = $request->amount;
                $withdraw->status = 'Pending';
                $withdraw->save();
                $data['success'] = 1;
                $data['message'] = __('Success');
            } else {
                $data['success'] = 0;
                $data['message'] = __('Balance exceed');
            }
            echo json_encode($data);
            exit;
        }

        $data['details'] = Auth::user()->details_key_value();
        $data['results'] = Withdraw::where('user_id', Auth::user()->id)->get();
        return view('payment.withdraws', $data);
    }
    
    // INICIO PLUGIN REDA
    /**
     * Registra en bank_dates las noches de una reserva con pago manual pendiente, sin duplicados.
     * Reemplaza las filas previas de la misma reserva (por reintentos) y hace una única inserción.
     * Al aprobar o rechazar, BookingsController::updateBookingStatus() lee y elimina estas filas por reserva.
     *
     * @param int $bookingId Id de la reserva
     * @param array $dates Lista de ['booking_id' => int, 'date' => 'Y-m-d']
     * @return void
     */
    protected function registerBankDates($bookingId, array $dates)
    {
        $rows = collect($dates)->unique('date')->values()->all();

        \Illuminate\Support\Facades\DB::transaction(function () use ($bookingId, $rows) {
            BankDate::where('booking_id', $bookingId)->delete();
            if (count($rows) > 0) {
                BankDate::insert($rows);
            }
        });
    }
    // FIN PLUGIN REDA

    public function addBookingPaymentInHostWallet($booking)
    {
        $walletBalance = Wallet::where('user_id', $booking->host_id)->first();
        $default_code = Currency::getAll()->firstWhere('default', 1)->code;
        $wallet_code = Currency::getAll()->firstWhere('id', $walletBalance->currency_id)->code;
        $balance = ( $walletBalance->balance + Common::convert_currency($default_code, $wallet_code, $booking->total) - Common::convert_currency($default_code, $wallet_code, $booking->service_charge) - Common::convert_currency($default_code, $wallet_code, $booking->accomodation_tax) - Common::convert_currency($default_code, $wallet_code, $booking->iva_tax) );
        Wallet::where(['user_id' => $booking->host_id])->update(['balance' => $balance]);
    }

}
