<?php

namespace App\Http\Controllers;

use Session, Common;
use Illuminate\Http\Request;
use App\Models\{
    Properties,
    Settings,
    SpaceType,
    PropertyType,
    Amenities,
    AmenityType,
    Currency,
    PropertyDates,
};

class SearchController extends Controller
{
    private $helper;
    private $mapKey;

    public function __construct()
    {
        $this->helper = new Common;
        $this->mapKey = Settings('restrict_api_key') == 'Yes' ? config("vrent.google_geocode_map_key") : config("vrent.google_map_key");
    }

    public function index(Request $request)
    {
        $location = $request->input('location');
        // Se codifica la dirección: los acentos y comas sin codificar hacen fallar la geocodificación
        $address = urlencode((string) $location);
        $map_where = 'https://maps.google.com/maps/api/geocode/json?key=' . $this->mapKey . '&address=' . $address . '&sensor=false';
        $geocode = $this->content_read($map_where);
        $json = json_decode($geocode);

        if (!isset($json->results) || !$json->results) {
            // Sin coordenadas el mapa queda en (0,0); el navegador intentará geocodificar (map-search.js)
            \Log::warning('Geocodificación fallida en búsqueda [' . $location . ']: ' . ($json->status ?? 'sin respuesta') . ' ' . ($json->error_message ?? ''));
        }


        if (isset($json->{'results'}) && $json->{'results'}) {
            $data['lat'] = isset($json->{'results'}[0]->{'geometry'}->{'location'}->{'lat'}) ? $json->{'results'}[0]->{'geometry'}->{'location'}->{'lat'} : 0;
            $data['long'] = isset($json->{'results'}[0]->{'geometry'}->{'location'}->{'lng'}) ? $json->{'results'}[0]->{'geometry'}->{'location'}->{'lng'} : 0;
        } else {
            if (config('vrent.app_demo')) {
                $firstProperty = Properties::where('status', 'Listed')->with('property_address')->first();
                if ($firstProperty && $firstProperty->property_address) {
                    $data['lat'] = $firstProperty->property_address->latitude;
                    $data['long'] = $firstProperty->property_address->longitude;
                } else {
                    $data['lat'] = 40.7128;
                    $data['long'] = -74.0060;
                }
            } else {
                $data['lat'] = 0;
                $data['long'] = 0;
            }
        }
        $data['location'] = $request->input('location');
        $data['checkin'] = $request->input('checkin');
        $data['checkout'] = $request->input('checkout');
        $data['guest'] = $request->input('guest');
        $data['bedrooms'] = $request->input('bedrooms');
        $data['beds'] = $request->input('beds');
        $data['bathrooms'] = $request->input('bathrooms');
        $data['min_price'] = $request->input('min_price');
        $data['max_price'] = $request->input('max_price');
        $data['location_types'] = isset($json?->results[0]) ? $json?->results[0]->address_components[0]->types[0] : null;
        $data['viewport'] = isset($json?->results[0]) ? (($json?->results[0]?->geometry->viewport->southwest->lng + $json->results[0]->geometry->viewport->southwest->lat) - ($json->results[0]->geometry->viewport->northeast->lng + $json->results[0]->geometry->viewport->northeast->lat)) : null;
        $data['space_type'] = SpaceType::getAll()->where('status', 'Active')->pluck('name', 'id');
        $data['property_type'] = PropertyType::getAll()->where('status', 'Active')->pluck('name', 'id');
        $data['amenities'] = Amenities::where('status', 'Active')->get();
        $data['amenities_type'] = AmenityType::pluck('name', 'id');

        $data['property_type_selected'] = explode(',', $request->input('property_type'));
        $data['space_type_selected'] = explode(',', $request->input('space_type'));
        $data['amenities_selected'] = explode(',', $request->input('amenities'));
        $currency = Currency::getAll();
        if (Session::get('currency'))
            $data['currency_symbol'] = $currency->firstWhere('code', Session::get('currency'))->symbol;
        else
            $data['currency_symbol'] = $currency->firstWhere('default', 1)->symbol;
        $minPrice = Settings::getAll()->where('name', 'min_search_price')->first()->value;
        $maxPrice = Settings::getAll()->where('name', 'max_search_price')->first()->value;
        $data['default_min_price'] = $this->helper->convert_currency(Currency::getAll()->firstWhere('default')->code, '', $minPrice);
        $data['default_max_price'] = $this->helper->convert_currency(Currency::getAll()->firstWhere('default')->code, '', $maxPrice);
        if (!$data['min_price']) {
            $data['min_price'] = $data['default_min_price'];
            $data['max_price'] = $data['default_max_price'];
        }
        $data['date_format'] = Settings::getAll()->firstWhere('name', 'date_format_type')->value;
        return view('search.view', $data);


    }

    function searchResult(Request $request)
    {
        if (config('vrent.app_demo')) {
            $properties = Properties::with([
                'property_address',
                'property_price',
                'users'
            ])->where('properties.status', 'Listed');

            echo $properties->paginate(Session::get('row_per_page'))->toJson();
            return;
        }

        $full_address = $request->input('location');
        $exploded_address = explode(',', $full_address);
        $city = $exploded_address[0];
        $checkin = $request->input('checkin');
        $checkout = $request->input('checkout');
        $guest = $request->input('guest');
        $bedrooms = $request->input('bedrooms');
        $beds = $request->input('beds');
        $bathrooms = $request->input('bathrooms');
        $property_type = $request->input('property_type');
        $space_type = $request->input('space_type');
        $amenities = $request->input('amenities');
        $book_type = $request->input('book_type');
        $map_details = $request->input('map_details');
        $min_price = $request->input('min_price');
        $max_price = $request->input('max_price');



        if (!is_array($property_type)) {
            if ($property_type != '') {
                $property_type = explode(',', $property_type);
            } else {
                $property_type = [];
            }
        }

        if (!is_array($space_type)) {
            if ($space_type != '') {
                $space_type = explode(',', $space_type);
            } else {
                $space_type = [];
            }
        }

        if (!is_array($book_type)) {
            if ($book_type != '') {
                $book_type = explode(',', $book_type);
            } else {
                $book_type = [];
            }
        }
        if (!is_array($amenities)) {
            if ($amenities != '') {
                $amenities = explode(',', $amenities);
            } else {
                $amenities = [];
            }
        }

        $property_type_val = [];
        $properties_whereIn = [];
        $space_type_val = [];

        $address = str_replace([" ", "%2C"], ["+", ","], "$full_address");
        $map_where = 'https://maps.google.com/maps/api/geocode/json?key=' . $this->mapKey . '&address=' . $address . '&sensor=false&libraries=places';
        $geocode = $this->content_read($map_where);
        $json = json_decode($geocode);

        if ($map_details != '') {
            $map_data = explode('~', $map_details);
            $minLat = $map_data[2];
            $minLong = $map_data[3];
            $maxLat = $map_data[4];
            $maxLong = $map_data[5];
            $data['lat'] = $minLat;

        } else {
            // $json es null si la geocodificación del servidor falla (clave inválida, sin red)
            if (!empty($json->results)) {
                $data['lat'] = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lat'};
                $data['long'] = $json->{'results'}[0]->{'geometry'}->{'location'}->{'lng'};

                $minLat = $data['lat'] - 0.35;
                $maxLat = $data['lat'] + 0.35;
                $minLong = $data['long'] - 0.35;
                $maxLong = $data['long'] + 0.35;
            } else {
                $data['lat'] = 0;
                $data['long'] = 0;

                $minLat = -1100;
                $maxLat = 1100;
                $minLong = -1100;
                $maxLong = 1100;
            }
        }

        $users_where['users.status'] = 'Active';

        $checkin = date('Y-m-d', strtotime($checkin));
        $checkout = date('Y-m-d', strtotime($checkout));

        $days = $this->helper->get_days($checkin, $checkout);
        unset($days[count($days) - 1]);

        $calendar_where['date'] = $days;

        $not_available_property_ids = PropertyDates::whereIn('date', $days)->where('status', 'Not available')->distinct()->pluck('property_id');
        $properties_where['properties.accommodates'] = $guest;

        $properties_where['properties.status'] = 'Listed';

        $property_approval = Settings::where('name', 'property_approval')->first()->value;
        $property_approval === 'Yes' ? ($properties_where['properties.is_verified'] = 'Approved') : '';

        if ($bedrooms) {
            $properties_where['properties.bedrooms'] = $bedrooms;
        }

        if ($bathrooms) {
            $properties_where['properties.bathrooms'] = $bathrooms;
        }

        if ($beds) {
            $properties_where['properties.beds'] = $beds;
        }

        if (count($space_type)) {
            foreach ($space_type as $space_value) {
                array_push($space_type_val, $space_value);
            }
            $properties_whereIn['properties.space_type'] = $space_type_val;
        }

        if (count($property_type)) {
            foreach ($property_type as $property_value) {
                array_push($property_type_val, $property_value);
            }

            $properties_whereIn['properties.property_type'] = $property_type_val;
        }

        $currency_rate = Currency::getAll()
            ->firstWhere('code', \Session::get('currency'))
            ->rate;

        if ($data['lat'] != 0) {
            $properties = Properties::with([
                'property_address',
                'property_price',
                'users'
            ])
                ->whereHas('property_address', function ($query) use ($minLat, $maxLat, $minLong, $maxLong) {
                    $query->whereRaw("latitude between $minLat and $maxLat and longitude between $minLong and $maxLong");
                })
                ->whereHas('property_price', function ($query) use ($min_price, $max_price, $currency_rate) {
                    $query->join('currency', 'currency.code', '=', 'property_price.currency_code');
                    $query->whereRaw('((price / currency.rate) * ' . $currency_rate . ') >= ' . $min_price . ' and ((price / currency.rate) * ' . $currency_rate . ') <= ' . $max_price);
                })
                ->whereHas('users', function ($query) use ($users_where) {
                    $query->where($users_where);
                })
                ->whereNotIn('id', $not_available_property_ids);

        } else {

            $properties = Properties::with([
                'property_address',
                'property_price',
                'users'
            ])
                ->whereHas('property_address', function ($query) use ($city) {
                    $query->whereRaw("city = '$city'");
                })
                ->whereHas('property_price', function ($query) use ($min_price, $max_price, $currency_rate) {
                    $query->join('currency', 'currency.code', '=', 'property_price.currency_code');
                    $query->whereRaw('((price / currency.rate) * ' . $currency_rate . ') >= ' . $min_price . ' and ((price / currency.rate) * ' . $currency_rate . ') <= ' . $max_price);
                })
                ->whereHas('users', function ($query) use ($users_where) {
                    $query->where($users_where);
                })
                ->whereNotIn('id', $not_available_property_ids);

        }

        if ($properties_where) {
            foreach ($properties_where as $row => $value) {
                if ($row == 'properties.accommodates' || $row == 'properties.bathrooms' || $row == 'properties.bedrooms' || $row == 'properties.beds') {
                    $operator = '>=';
                } else {
                    $operator = '=';
                }

                if ($value == '') {
                    $value = 0;
                }

                $properties = $properties->where(function ($query) use ($row, $operator, $value) {
                    $query->where($row, $operator, $value);
                    $query->orWhereNull('properties.is_verified');
                });
            }
        }

        if ($properties_whereIn) {
            foreach ($properties_whereIn as $row_properties_whereIn => $value_properties_whereIn) {
                $properties = $properties->whereIn($row_properties_whereIn, array_values($value_properties_whereIn));
            }
        }

        if (count($amenities)) {
            foreach ($amenities as $amenities_value) {
                $properties = $properties->whereRaw('find_in_set(' . $amenities_value . ', amenities)');
            }
        }

        if (count($book_type) && count($book_type) != 2) {
            foreach ($book_type as $book_value) {
                $properties = $properties->where('booking_type', $book_value);
            }
        }

        echo $properties->paginate(Session::get('row_per_page'))->toJson();
    }

    public function content_read($url)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL, $url);
        $result = curl_exec($ch);
        curl_close($ch);

        return $result;
    }
}
