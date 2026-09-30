<?php

namespace App\Support;

class BangladeshGeoData
{
    /**
     * Complete mapping of Bangladesh Districts to their respective Thanas/Upazilas.
     */
    public const DATA = [
        'Bagerhat' => [
            'Bagerhat Sadar', 'Chitalmari', 'Fakirhat', 'Kachua', 'Mollahat',
            'Mongla', 'Morrelganj', 'Rampal', 'Sarankhola',
        ],
        'Bandarban' => [
            'Bandarban Sadar', 'Alikadam', 'Lama', 'Naikhongchhari',
            'Rowangchhari', 'Ruma', 'Thanchi',
        ],
        'Barguna' => [
            'Barguna Sadar', 'Amtali', 'Bamna', 'Betagi', 'Patharghata', 'Taltali',
        ],
        'Barishal' => [
            'Barishal Sadar', 'Agailjhara', 'Babuganj', 'Bakerganj', 'Banaripara',
            'Gaurnadi', 'Hizla', 'Mehendiganj', 'Muladi', 'Wazirpur',
        ],
        'Bhola' => [
            'Bhola Sadar', 'Borhanuddin', 'Char Fasson', 'Daulatkhan',
            'Lalmohan', 'Manpura', 'Tazumuddin',
        ],
        'Bogura' => [
            'Bogura Sadar', 'Adamdighi', 'Dhunat', 'Dhupchanchia', 'Gabtali',
            'Kahaloo', 'Nandigram', 'Sariakandi', 'Shajahanpur', 'Sherpur',
            'Shibganj', 'Sonatala',
        ],
        'Brahmanbaria' => [
            'Brahmanbaria Sadar', 'Ashuganj', 'Akhaura', 'Bancharampur',
            'Bijoynagar', 'Kasba', 'Nabinagar', 'Nasirnagar', 'Sarail',
        ],
        'Chandpur' => [
            'Chandpur Sadar', 'Faridganj', 'Haimchar', 'Haziganj',
            'Kachua', 'Matlab Dakshin', 'Matlab Uttar', 'Shahrasti',
        ],
        'Chapainawabganj' => [
            'Chapainawabganj Sadar', 'Bholahat', 'Gomastapur', 'Nachole', 'Shibganj',
        ],
        'Chattogram' => [
            'Anwara', 'Bakalia', 'Banshkhali', 'Bayazid', 'Boalkhali',
            'Chandanaish', 'Chandgaon', 'Chawkbazar', 'Double Mooring',
            'Fatikchhari', 'Halishahar', 'Hathazari', 'Karnafuli', 'Khulshi',
            'Kotwali', 'Lohagara', 'Mirsharai', 'Pahartali', 'Panchlaish',
            'Patenga', 'Patiya', 'Rangunia', 'Raozan', 'Sandwip', 'Satkania', 'Sitakunda',
        ],
        'Chuadanga' => [
            'Chuadanga Sadar', 'Alamdanga', 'Damurhuda', 'Jibannagar',
        ],
        'Comilla' => [
            'Cumilla Adarsha Sadar', 'Cumilla Sadar Dakshin', 'Barura', 'Brahmanpara',
            'Burichang', 'Chandina', 'Chauddagram', 'Daudkandi', 'Debidwar',
            'Homna', 'Laksam', 'Lalmai', 'Meghna', 'Monohargonj', 'Muradnagar',
            'Nangalkot', 'Titas',
        ],
        'Cox\'s Bazar' => [
            'Cox\'s Bazar Sadar', 'Chakaria', 'Maheshkhali', 'Teknaf',
            'Ramu', 'Ukhiya', 'Pekua', 'Kutubdia', 'Eidgaon',
        ],
        'Dhaka' => [
            'Adabor', 'Badda', 'Bangshal', 'Biman Bandar', 'Cantonment',
            'Chawkbazar', 'Dakshinkhan', 'Darus Salam', 'Demra', 'Dhamrai',
            'Dhanmondi', 'Dohar', 'Gendaria', 'Gulshan', 'Hazaribagh',
            'Jatrabari', 'Kadamtali', 'Kafrul', 'Kalabagan', 'Kamrangirchar',
            'Keraniganj', 'Khilgaon', 'Khilkhet', 'Kotwali', 'Lalbagh',
            'Mirpur', 'Mohammadpur', 'Motijheel', 'Nawabganj', 'New Market',
            'Pallabi', 'Paltan', 'Ramna', 'Rampura', 'Sabujbagh', 'Savar',
            'Shah Ali', 'Shahbagh', 'Sher-e-Bangla Nagar', 'Shyampur',
            'Sutrapur', 'Tejgaon', 'Tejgaon Industrial Area', 'Turag',
            'Uttar Khan', 'Uttara',
        ],
        'Dinajpur' => [
            'Dinajpur Sadar', 'Birampur', 'Birganj', 'Biral', 'Bochaganj',
            'Chirirbandar', 'Phulbari', 'Ghoraghat', 'Hakimpur', 'Kaharole',
            'Khansama', 'Nawabganj', 'Parbatipur',
        ],
        'Faridpur' => [
            'Faridpur Sadar', 'Boalmari', 'Alfadanga', 'Madhukhali',
            'Bhanga', 'Nagarkanda', 'Charbhadrasan', 'Sadarpur', 'Saltha',
        ],
        'Feni' => [
            'Feni Sadar', 'Chhagalnaiya', 'Daganbhuiyan', 'Parshuram',
            'Fulgazi', 'Sonagazi',
        ],
        'Gaibandha' => [
            'Gaibandha Sadar', 'Fulchhari', 'Gobindaganj', 'Palashbari',
            'Sadullapur', 'Sughatta', 'Sundarganj',
        ],
        'Gazipur' => [
            'Gazipur Sadar', 'Kaliakair', 'Kaliganj', 'Kapasia', 'Sreepur', 'Tongi',
        ],
        'Gopalganj' => [
            'Gopalganj Sadar', 'Kashiani', 'Kotalipara', 'Muksudpur', 'Tungipara',
        ],
        'Habiganj' => [
            'Habiganj Sadar', 'Ajmiriganj', 'Bahubal', 'Baniyachong',
            'Chunarughat', 'Lakhai', 'Madhabpur', 'Nabiganj', 'Sayestaganj',
        ],
        'Jamalpur' => [
            'Jamalpur Sadar', 'Bakshiganj', 'Dewanganj', 'Islampur',
            'Madarganj', 'Melandaha', 'Sarishabari',
        ],
        'Jashore' => [
            'Jashore Sadar', 'Abhaynagar', 'Bagherpara', 'Chaugachha',
            'Jhikargachha', 'Keshabpur', 'Manirampur', 'Sharsha',
        ],
        'Jhalakathi' => [
            'Jhalakathi Sadar', 'Kathalia', 'Nalchhiti', 'Rajapur',
        ],
        'Jhenaidah' => [
            'Jhenaidah Sadar', 'Harinakundu', 'Kaliganj', 'Kotchandpur',
            'Maheshpur', 'Shailkupa',
        ],
        'Joypurhat' => [
            'Joypurhat Sadar', 'Akkelpur', 'Kalai', 'Khetlal', 'Panchbibi',
        ],
        'Khagrachhari' => [
            'Khagrachhari Sadar', 'Dighinala', 'Lakshmichhari', 'Mahalchhari',
            'Manikchhari', 'Matiranga', 'Panchhari', 'Ramgarh', 'Guimara',
        ],
        'Khulna' => [
            'Khulna Sadar', 'Daulatpur', 'Khalishpur', 'Khan Jahan Ali',
            'Kotwali', 'Sonadanga', 'Harintana', 'Batiaghata', 'Dacope',
            'Dumuria', 'Dighalia', 'Koyra', 'Paikgachha', 'Phultala', 'Rupsha', 'Terokhada',
        ],
        'Kishoreganj' => [
            'Kishoreganj Sadar', 'Bajitpur', 'Bhairab', 'Hossainpur',
            'Itna', 'Karimganj', 'Katiadi', 'Kuliarchar', 'Mithamain',
            'Nikli', 'Pakundia', 'Tarail',
        ],
        'Kurigram' => [
            'Kurigram Sadar', 'Bhurungamari', 'Char Rajibpur', 'Chilmari',
            'Phulbari', 'Nageshwari', 'Rajarhat', 'Raomari', 'Ulipur',
        ],
        'Kushtia' => [
            'Kushtia Sadar', 'Bheramara', 'Daulatpur', 'Khoksa',
            'Kumarkhali', 'Mirpur',
        ],
        'Lakshmipur' => [
            'Lakshmipur Sadar', 'Raipur', 'Ramganj', 'Ramgati', 'Kamalnagar',
        ],
        'Lalmonirhat' => [
            'Lalmonirhat Sadar', 'Aditmari', 'Hatibandha', 'Kaliganj', 'Patgram',
        ],
        'Madaripur' => [
            'Madaripur Sadar', 'Kalkini', 'Rajoir', 'Shibchar', 'Dasar',
        ],
        'Magura' => [
            'Magura Sadar', 'Mohammadpur', 'Shalikha', 'Sreepur',
        ],
        'Manikganj' => [
            'Manikganj Sadar', 'Singair', 'Shibalaya', 'Saturia',
            'Harirampur', 'Ghior', 'Daulatpur',
        ],
        'Meherpur' => [
            'Meherpur Sadar', 'Gangni', 'Mujibnagar',
        ],
        'Moulvibazar' => [
            'Moulvibazar Sadar', 'Barlekha', 'Juri', 'Kamalganj',
            'Kulaura', 'Rajnagar', 'Sreemangal',
        ],
        'Munshiganj' => [
            'Munshiganj Sadar', 'Sreenagar', 'Sirajdikhan',
            'Louhajang', 'Tongibari', 'Gazaria',
        ],
        'Mymensingh' => [
            'Mymensingh Sadar', 'Bhaluka', 'Dhobaura', 'Fulbaria',
            'Gaffargaon', 'Gauripur', 'Haluaghat', 'Ishwarganj',
            'Muktagachha', 'Nandail', 'Phulpur', 'Trishal', 'Tara Khanda',
        ],
        'Naogaon' => [
            'Naogaon Sadar', 'Atrai', 'Badalgachhi', 'Dhamoirhat',
            'Manda', 'Mohadevpur', 'Niamatpur', 'Patnitala', 'Porsha',
            'Raninagar', 'Sapahar',
        ],
        'Narail' => [
            'Narail Sadar', 'Kalia', 'Lohagara',
        ],
        'Narayanganj' => [
            'Narayanganj Sadar', 'Araihazar', 'Bandar', 'Rupganj', 'Sonargaon',
        ],
        'Narsingdi' => [
            'Narsingdi Sadar', 'Belabo', 'Monohardi', 'Palash',
            'Raipura', 'Shibpur',
        ],
        'Natore' => [
            'Natore Sadar', 'Bagatipara', 'Baraigram', 'Gurudaspur',
            'Lalpur', 'Singra', 'Naldanga',
        ],
        'Netrokona' => [
            'Netrokona Sadar', 'Atpara', 'Barhatta', 'Durgapur',
            'Kalmakanda', 'Kendua', 'Madan', 'Mohanganj', 'Purbadhala', 'Khaliajuri',
        ],
        'Nilphamari' => [
            'Nilphamari Sadar', 'Dimla', 'Domar', 'Jaldhaka',
            'Kishoreganj', 'Syedpur',
        ],
        'Noakhali' => [
            'Noakhali Sadar', 'Begumganj', 'Chatkhil', 'Companiganj',
            'Hatiya', 'Senbagh', 'Sonaimuri', 'Subarnachar', 'Kabirhat',
        ],
        'Pabna' => [
            'Pabna Sadar', 'Atgharia', 'Bera', 'Bhangura',
            'Chatmohar', 'Faridpur', 'Ishwardi', 'Santhia', 'Sujanagar',
        ],
        'Panchagarh' => [
            'Panchagarh Sadar', 'Atwari', 'Boda', 'Debiganj', 'Tetulia',
        ],
        'Patuakhali' => [
            'Patuakhali Sadar', 'Bauphal', 'Dashmina', 'Dumki',
            'Galachipa', 'Kalapara', 'Mirzaganj', 'Rangabali',
        ],
        'Pirojpur' => [
            'Pirojpur Sadar', 'Bhandaria', 'Kawkhali', 'Mathbaria',
            'Nazirpur', 'Nesarabad (Swarupkati)', 'Indurkani',
        ],
        'Rajbari' => [
            'Rajbari Sadar', 'Goalanda', 'Pangsha', 'Baliakandi', 'Kalukhali',
        ],
        'Rajshahi' => [
            'Boalia', 'Motihar', 'Rajpara', 'Shah Makhdum', 'Chandrima',
            'Katakhali', 'Kasiadanga', 'Bagha', 'Bagmara', 'Charghat',
            'Durgapur', 'Godagari', 'Mohanpur', 'Paba', 'Puthia', 'Tanore',
        ],
        'Rangamati' => [
            'Rangamati Sadar', 'Baghaichhari', 'Barkal', 'Belaichhari',
            'Juraichhari', 'Kaptai', 'Kawkhali', 'Langadu', 'Naniarchar', 'Rajasthali',
        ],
        'Rangpur' => [
            'Rangpur Sadar', 'Badarganj', 'Gangachhara', 'Kaunia',
            'Mithapukur', 'Pirgachha', 'Pirganj', 'Taraganj',
        ],
        'Satkhira' => [
            'Satkhira Sadar', 'Assasuni', 'Debhata', 'Kalaroa',
            'Kaliganj', 'Shyamnagar', 'Tala',
        ],
        'Shariatpur' => [
            'Shariatpur Sadar', 'Damudya', 'Naria', 'Jajira',
            'Bhedarganj', 'Gosairhat',
        ],
        'Sherpur' => [
            'Sherpur Sadar', 'Jhenaigati', 'Nakla', 'Nalitabari', 'Sreebardi',
        ],
        'Sirajganj' => [
            'Sirajganj Sadar', 'Belkuchi', 'Chauhali', 'Kamarkhanda',
            'Kazipur', 'Raiganj', 'Shahjadpur', 'Tarash', 'Ullahpara',
        ],
        'Sunamganj' => [
            'Sunamganj Sadar', 'Bishwamvarpur', 'Chhatak', 'Derai',
            'Dharamapasha', 'Dowarabazar', 'Jagannathpur', 'Jamalganj',
            'Sullah', 'Tahirpur', 'Shanthiganj',
        ],
        'Sylhet' => [
            'Sylhet Sadar', 'Balaganj', 'Beanibazar', 'Bishwanath',
            'Companiganj', 'Fenchuganj', 'Golapganj', 'Gowainghat',
            'Jaintiapur', 'Kanaighat', 'Osmani Nagar', 'South Surma', 'Zakiganj',
        ],
        'Tangail' => [
            'Tangail Sadar', 'Basail', 'Bhuapur', 'Delduar', 'Ghatail',
            'Gopalpur', 'Madhupur', 'Mirzapur', 'Nagarpur', 'Sakhipur',
            'Dhanbari', 'Kalihati',
        ],
        'Thakurgaon' => [
            'Thakurgaon Sadar', 'Baliadangi', 'Haripur', 'Pirganj', 'Ranisankail',
        ],
    ];

    /**
     * Get an associative array of all districts.
     *
     * @return array<string, string>
     */
    public static function getDistricts(): array
    {
        $keys = array_keys(self::DATA);
        sort($keys);

        return array_combine($keys, $keys);
    }

    /**
     * Get thanas for a specific district (or all thanas if no district given).
     *
     * @return array<string, string>
     */
    public static function getThanas(?string $district = null): array
    {
        if (empty($district)) {
            return [];
        }

        // Case-insensitive / lenient district matching
        $match = null;
        foreach (self::DATA as $distKey => $thanas) {
            if (strcasecmp($distKey, trim($district)) === 0) {
                $match = $thanas;
                break;
            }
        }

        if (! $match) {
            return [];
        }

        sort($match);

        return array_combine($match, $match);
    }
}
