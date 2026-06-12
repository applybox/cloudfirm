<?php
namespace App\Console\Commands;

use App\Models\ClientUser;
use App\Models\User;
use App\Models\Client;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportLegacyUsers extends Command
{
    protected $signature = 'import:legacy-users {--dry-run : Preview without saving}';
    protected $description = 'Import legacy Flamme Rouge users into CloudFirm';

    const TENANT_ID = 1;
    const TEMP_PASSWORD = 'Welcome1!';

    // Raw legacy user data
    private array $legacyUsers = [
        ['id'=>408,'email'=>'jamie@cyclinglogistics.cc','firstname'=>'Jamie','familyname'=>'','telephone'=>'','mobile'=>'7540252948','type'=>'admin','disabled'=>0,'client_id'=>null],
        ['id'=>493,'email'=>'charlottequiggin@icloud.com','firstname'=>'Charlotte','familyname'=>'Quiggin','telephone'=>'01234 266204','mobile'=>'','type'=>'admin','disabled'=>0,'client_id'=>null],
        ['id'=>538,'email'=>'operations@cyclinglogistics.cc','firstname'=>'Warehouse','familyname'=>'Operations','telephone'=>'01234 905441','mobile'=>'7883387838','type'=>'admin','disabled'=>0,'client_id'=>null],
        ['id'=>548,'email'=>'bookings@cyclinglogistics.cc','firstname'=>'Jemimah','familyname'=>'Orphanou','telephone'=>'7983023937','mobile'=>'7983023937','type'=>'admin','disabled'=>0,'client_id'=>null],
        ['id'=>424,'email'=>'sales@flammerouge.cc','firstname'=>'Sarah','familyname'=>'Hooper','telephone'=>'01234 266204','mobile'=>'','type'=>'admin','disabled'=>0,'client_id'=>null],
        // Drivers
        ['id'=>439,'email'=>'flamme_rouge_van2@icloud.com','firstname'=>'Paul','familyname'=>'Ambrose','telephone'=>'7939977459','mobile'=>'','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>444,'email'=>'syed@applybox.co.uk','firstname'=>'Test','familyname'=>'Driver','telephone'=>'','mobile'=>'7985763982','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>454,'email'=>'rsalsbury18@gmail.com','firstname'=>'Rich','familyname'=>'S','telephone'=>'7883387838','mobile'=>'7883387838','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>470,'email'=>'davewatson@hotmail.co.uk','firstname'=>'Dave','familyname'=>'Watson','telephone'=>'7733305049','mobile'=>'07733 305 049','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>474,'email'=>'jamie+1@flammerouge.cc','firstname'=>'Jamie','familyname'=>'Driver','telephone'=>'','mobile'=>'','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>528,'email'=>'pscanes@aol.com','firstname'=>'Paul','familyname'=>'Scanes','telephone'=>'7968041795','mobile'=>'7968041795','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>531,'email'=>'www88KP@aol.com','firstname'=>'Karlo','familyname'=>'Porter Price','telephone'=>'7707800737','mobile'=>'7707800737','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>544,'email'=>'Adam@roefamily.org.uk','firstname'=>'Adam','familyname'=>'Roe','telephone'=>'7867527514','mobile'=>'7867527514','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>551,'email'=>'davidlloyd2899@gmail.com','firstname'=>'Dave','familyname'=>'Lloyd','telephone'=>'7478828852','mobile'=>'7478828852','type'=>'driver','disabled'=>0,'client_id'=>null],
        ['id'=>552,'email'=>'oddjobandy55@gmail.com','firstname'=>'Andy','familyname'=>'Decaux','telephone'=>'7817638641','mobile'=>'7817638641','type'=>'driver','disabled'=>0,'client_id'=>null],
        // Clients
        ['id'=>409,'email'=>'snushah@yahoo.com','firstname'=>'Syed','familyname'=>'Shah','telephone'=>'7985763982','mobile'=>'7985763982','type'=>'client','disabled'=>0,'client_id'=>'recUbb8wqUZFAGnW4'],
        ['id'=>410,'email'=>'accounts@pearsoncycles.com','firstname'=>'Pearson','familyname'=>'1860 Accounts','telephone'=>'2038287696','mobile'=>'7553885022','type'=>'client','disabled'=>0,'client_id'=>'recrIjqSE5nvgO6RI'],
        ['id'=>411,'email'=>'info@forkliftbike.com','firstname'=>'Steve','familyname'=>'','telephone'=>'07881 103207','mobile'=>'07881 103207','type'=>'client','disabled'=>0,'client_id'=>'recBj99lTs0FYaRII'],
        ['id'=>412,'email'=>'sales@brixtoncycles.co.uk','firstname'=>'Terry','familyname'=>'','telephone'=>'020 7733 6055','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recBZaji9WsIiH49c'],
        ['id'=>413,'email'=>'sales@activcycles.co.uk','firstname'=>'Ian','familyname'=>'Lloyd','telephone'=>'01233 424002','mobile'=>'7792206762','type'=>'client','disabled'=>0,'client_id'=>'recUEONiTYNoA3C7z'],
        ['id'=>431,'email'=>'simon@theedgecycleworks.com','firstname'=>'Simon','familyname'=>'','telephone'=>'01524 840800','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'reclA4qToHjGsldwi'],
        ['id'=>415,'email'=>'Ioana.Stoica@beds.ac.uk','firstname'=>'Ioana','familyname'=>'Stoica','telephone'=>'7818467017','mobile'=>'7818467017','type'=>'client','disabled'=>1,'client_id'=>'recAwoNOCLAjZAg8Q'],
        ['id'=>416,'email'=>'shop@bigbearbikes.co.uk','firstname'=>'David','familyname'=>'','telephone'=>'01751 474220','mobile'=>'7557345372','type'=>'client','disabled'=>0,'client_id'=>'recWoBz5SYjPm6ZHf'],
        ['id'=>417,'email'=>'shop@redkitecycles.co.uk','firstname'=>'Adrian','familyname'=>'/ Joe','telephone'=>'0121 745 2618','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recxSVC37OoX5TIlQ'],
        ['id'=>434,'email'=>'asheen@applybox.co.uk','firstname'=>'Manne','familyname'=>'Owkens','telephone'=>'','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recy6InVWbbufDMSF'],
        ['id'=>419,'email'=>'martin@southdownsbikes.com','firstname'=>'Denise','familyname'=>'','telephone'=>'01903 745534','mobile'=>'7860792843','type'=>'client','disabled'=>0,'client_id'=>'recfDxCcorubMGQeV'],
        ['id'=>430,'email'=>'lawrence@thetristore.com','firstname'=>'Lawrence','familyname'=>'','telephone'=>'01323 417071','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'rec79267SvVgUt4ex'],
        ['id'=>421,'email'=>'alessio@bespokecycling.com','firstname'=>'Alessio','familyname'=>'Sarnella','telephone'=>'2077961263','mobile'=>'7921856505','type'=>'client','disabled'=>0,'client_id'=>'reciSeE38HVRQ4RNu'],
        ['id'=>422,'email'=>'andy@saddlesafari.co.uk','firstname'=>'Andy','familyname'=>'','telephone'=>'01628 477020','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recVauKYilWbNfphL'],
        ['id'=>423,'email'=>'info@allridenow.co.uk','firstname'=>'Dan','familyname'=>'','telephone'=>'01730 817563','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec8YF6CMvSjZpWOb'],
        ['id'=>432,'email'=>'mark.larrington@itconnections.co.uk','firstname'=>'Test','familyname'=>'Man','telephone'=>'1234567890','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recUXrZr9mLVr9NRO'],
        ['id'=>433,'email'=>'info@ride-247.co.uk','firstname'=>'Dave','familyname'=>'','telephone'=>'01285 642247','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'recTfJgb7yZ1y43Ni'],
        ['id'=>429,'email'=>'anne@weareunearth.com','firstname'=>'Anne','familyname'=>'Brillet','telephone'=>'','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'recVkeTZfruoklYwm'],
        ['id'=>435,'email'=>'info@larkfieldcycles.co.uk','firstname'=>'Tony','familyname'=>'','telephone'=>'01732 847438','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recMD8nzahFWu4Sl8'],
        ['id'=>436,'email'=>'support@cycleexchange.co.uk','firstname'=>'Karen','familyname'=>'Connelley','telephone'=>'0208 546 8289','mobile'=>'7740078412','type'=>'client','disabled'=>0,'client_id'=>'rec0LkgjZc8X0FKSx'],
        ['id'=>437,'email'=>'jez@baycycles.co.uk','firstname'=>'Jez','familyname'=>'','telephone'=>'01803 316785','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'recmemjI44zvvS1og'],
        ['id'=>438,'email'=>'sales@ajcycles.co.uk','firstname'=>'Paul','familyname'=>'','telephone'=>'01933 353238','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'recXx2mDHXS9L9itE'],
        ['id'=>545,'email'=>'hello@clunkerz.cc','firstname'=>'Darren','familyname'=>'P','telephone'=>'7572453488','mobile'=>'7572453488','type'=>'client','disabled'=>0,'client_id'=>'recexjSLFgtk2p6X0'],
        ['id'=>447,'email'=>'pavol@manchesterbikes.co.uk','firstname'=>'Pavol','familyname'=>'Gajdos','telephone'=>'1617695050','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'recVtwITHP8ORHSm6'],
        ['id'=>445,'email'=>'team@brink.uk','firstname'=>'Ste','familyname'=>'','telephone'=>'01462 600111','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'receneeOzPXsDYpXc'],
        ['id'=>446,'email'=>'shop@twelve50bikes.com','firstname'=>'Rick','familyname'=>'Minshull','telephone'=>'01928 898011','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'rec5A2GzGSbimUiw7'],
        ['id'=>452,'email'=>'Sales@teamcycles.org','firstname'=>'Tim','familyname'=>'','telephone'=>'0191 300 1590','mobile'=>'','type'=>'client','disabled'=>1,'client_id'=>'rech8VG3pkyf6QZn7'],
        ['id'=>451,'email'=>'joe.nickless@athertonbikes.com','firstname'=>'Joe','familyname'=>'Nickless','telephone'=>'01654 701383','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recIxrV1hBD2vYPdH'],
        ['id'=>453,'email'=>'snushah@gmail.com','firstname'=>'Andrew','familyname'=>'Fish','telephone'=>'7985763982','mobile'=>'7985763982','type'=>'client','disabled'=>0,'client_id'=>'rec8mmvaphvgm3wXz'],
        ['id'=>505,'email'=>'shop@kenellerkercycles.co.uk','firstname'=>'John','familyname'=>'','telephone'=>'01482 446341','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recelZfDNBYbSVLRU'],
        ['id'=>458,'email'=>'customercare@sigmasports.com','firstname'=>'Tom','familyname'=>'Hughes','telephone'=>'0333 006 8833','mobile'=>'7702277298','type'=>'client','disabled'=>0,'client_id'=>'reclcqVcn6IOAZVPd'],
        ['id'=>459,'email'=>'taunton@bicyclechain.co.uk','firstname'=>'Lyndsey','familyname'=>'Kenchington','telephone'=>'01823 252499','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recooX34BOtiJPTMU'],
        ['id'=>460,'email'=>'areamanager@cyclerevolution.net','firstname'=>'Rob','familyname'=>'Good','telephone'=>'01206 699837','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recQvTHnTZaCQ59w2'],
        ['id'=>461,'email'=>'colchester@cyclerevolution.net','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01206 764545','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec9NWc5WmPDjQ0Uw'],
        ['id'=>462,'email'=>'clipin@cycleevolution.net','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01206 764865','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec0Srle5a70k05LE'],
        ['id'=>463,'email'=>'sales@kineticrevolution.co.uk','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01206 364411','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'reckHzvp1gwdg4HST'],
        ['id'=>464,'email'=>'ipswich@cyclerevolution.net','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01473 712751','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recZjUCXMwsRVQSKx'],
        ['id'=>465,'email'=>'info@giant-norwich.co.uk','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01603 931825','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recKmUVqXQP1TbSLb'],
        ['id'=>466,'email'=>'norwich@specializedconceptstore.co.uk','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01603 514578','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recYxgSmG0dLurha3'],
        ['id'=>467,'email'=>'info@giant-cambridge.co.uk','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01223 415349','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recdp8lijbVydlD0D'],
        ['id'=>468,'email'=>'chelmsford@specializedconceptstore.co.uk','firstname'=>'George','familyname'=>'Shipman','telephone'=>'01245 265595','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec1XRt7qFs1aVn7n'],
        ['id'=>469,'email'=>'Alpina.Haque@luton.gov.uk','firstname'=>'Alpina','familyname'=>'Haque','telephone'=>'01582 546392','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recP1NSOZS3yex240'],
        ['id'=>471,'email'=>'info@enigmabikes.com','firstname'=>'Christine','familyname'=>'Walker','telephone'=>'1323845849','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recWBKJ60TaGi30Ee'],
        ['id'=>472,'email'=>'lee@meteorworks.co.uk','firstname'=>'Lee','familyname'=>'Prescott','telephone'=>'01926 842469','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recluNnx2DXF7xrNC'],
        ['id'=>473,'email'=>'sales@viresvelo.com','firstname'=>'Rob','familyname'=>'Wicks','telephone'=>'1953687330','mobile'=>'7931622559','type'=>'client','disabled'=>0,'client_id'=>'recc9jlhIRsRlBiOL'],
        ['id'=>475,'email'=>'hello@prontobikes.co.uk','firstname'=>'Justin','familyname'=>'Hoy','telephone'=>'01373 471439','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recvdfdMcWGKOuLpA'],
        ['id'=>476,'email'=>'adam.garner@adaptivedcs.com','firstname'=>'Adam','familyname'=>'Garner','telephone'=>'07971 991 630','mobile'=>'07971 991 630','type'=>'client','disabled'=>0,'client_id'=>'recjqlRgB5nvnRbug'],
        ['id'=>477,'email'=>'matt.ryley@upgradebikes.co.uk','firstname'=>'Matt','familyname'=>'Ryley','telephone'=>'01403 711 611','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec1mNGRfh8YJYXnE'],
        ['id'=>478,'email'=>'paul@cycling2000.co.uk','firstname'=>'Paul','familyname'=>'Thrupp','telephone'=>'','mobile'=>'7483801007','type'=>'client','disabled'=>0,'client_id'=>'recwM1kWSHnuSQAaZ'],
        ['id'=>479,'email'=>'web@bikesheduk.com','firstname'=>'Phil','familyname'=>'Gibbs','telephone'=>'07956203203','mobile'=>'7956203203','type'=>'client','disabled'=>0,'client_id'=>'recA2myOJY5dyWvDp'],
        ['id'=>480,'email'=>'sales@primocycles.co.uk','firstname'=>'Stephen','familyname'=>'','telephone'=>'01223 500502','mobile'=>'7804644868','type'=>'client','disabled'=>0,'client_id'=>'receHoRcxcrbMa7GI'],
        ['id'=>481,'email'=>'joe@primera-sports.com','firstname'=>'Tracey','familyname'=>'Temple','telephone'=>'01202 775588','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'reci8uu6V9REZTGtY'],
        ['id'=>482,'email'=>'sales@hoopsvelo.com','firstname'=>'accounts@eaststcycles.com','familyname'=>'','telephone'=>'1252448836','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recnDJQVdNXxwSDvH'],
        ['id'=>483,'email'=>'calvin.pearson@laka.co.uk','firstname'=>'Calvin','familyname'=>'Pearson','telephone'=>'1224980590','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recGsnFlmcKyCrFZD'],
        ['id'=>484,'email'=>'sales@cooksoncycles.co.uk','firstname'=>'Shaun','familyname'=>'','telephone'=>'0161-766-2633','mobile'=>'7903883684','type'=>'client','disabled'=>0,'client_id'=>'recQBXzEq6dwXIUDS'],
        ['id'=>485,'email'=>'contact@webuycycle.co.uk','firstname'=>'Jenny','familyname'=>'Martin','telephone'=>'01332 314007','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recBcrvIorRsF8b7E'],
        ['id'=>487,'email'=>'asacycles2017@gmail.com','firstname'=>'Sarah','familyname'=>'Sherratt','telephone'=>'01283 222211','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'reco4GrWsiVUFA5BF'],
        ['id'=>488,'email'=>'william.moore@hoodbikes.co.uk','firstname'=>'William','familyname'=>'Moore','telephone'=>'01924 665592','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recrwXMbLXYDGu5V6'],
        ['id'=>489,'email'=>'michelle.wheeler@shoosmiths.com','firstname'=>'Michelle','familyname'=>'Wheeler','telephone'=>'03700 866 864','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recvFfpwisqfPDYiG'],
        ['id'=>490,'email'=>'davequinn@thebikefactory.co.uk','firstname'=>'Dave','familyname'=>'Quinn','telephone'=>'01244 317893','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recoZTVT2q78r9mQp'],
        ['id'=>491,'email'=>'hello@templecycles.com','firstname'=>'Matt','familyname'=>'Mears','telephone'=>'447534822565','mobile'=>'7534822565','type'=>'client','disabled'=>0,'client_id'=>'reczcpEfQTjqiQnE3'],
        ['id'=>492,'email'=>'info@pedalevolution.com','firstname'=>'Nick','familyname'=>'Woodsford','telephone'=>'0333 090 8886','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recWYn4bsavmTY78P'],
        ['id'=>494,'email'=>'mailorder@wheelbase.co.uk','firstname'=>'Mail Order','familyname'=>'WheelBase','telephone'=>'01539 821443','mobile'=>'7469171027','type'=>'client','disabled'=>0,'client_id'=>'recYKbwj22x8cjQ6j'],
        ['id'=>495,'email'=>'office@targetcomposites.co.uk','firstname'=>'Anna','familyname'=>'','telephone'=>'01565 777 395','mobile'=>'7490566525','type'=>'client','disabled'=>0,'client_id'=>'reci4Kdqwwyok1QW2'],
        ['id'=>496,'email'=>'eastgrinstead@onyourbike.com','firstname'=>'Robert','familyname'=>'Chappell','telephone'=>'01342 777700','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recPOSXarSWw0jzjH'],
        ['id'=>497,'email'=>'robert@onyourbike.com','firstname'=>'Robert','familyname'=>'Chappell','telephone'=>'0207 378 6669','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recogaeexDPlPJ00h'],
        ['id'=>498,'email'=>'Birmingham@onyourbike.com','firstname'=>'Robert','familyname'=>'Chappell','telephone'=>'0121 666 6933','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec6iUzySptyhWyzj'],
        ['id'=>499,'email'=>'Andy.gray@pau.co.uk','firstname'=>'Susan','familyname'=>'Burgoyne','telephone'=>'01782 644861','mobile'=>'7834318722','type'=>'client','disabled'=>0,'client_id'=>'recg9pMje01TSWK26'],
        ['id'=>500,'email'=>'info@buyabike.co.uk','firstname'=>'Julie','familyname'=>'Case','telephone'=>'01257 794991','mobile'=>'7905326152','type'=>'client','disabled'=>0,'client_id'=>'recJy3S7C57WAN0sE'],
        ['id'=>501,'email'=>'claims@yellowjersey.co.uk','firstname'=>'claims@yellowjersey.co,uk','familyname'=>'','telephone'=>'0333 003 0600','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recvqM22g5FbwGjfQ'],
        ['id'=>502,'email'=>'otley@chevincycles.com','firstname'=>'Sanjai','familyname'=>'Bhatia','telephone'=>'01943 462 773','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recvAkV5hgn65W4NV'],
        ['id'=>503,'email'=>'harrogate@chevincycles.com','firstname'=>'Sanjai','familyname'=>'Bhatia','telephone'=>'01423 568 222','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recejJ27rk5ZqY23i'],
        ['id'=>504,'email'=>'info@prologuecycling.co.uk','firstname'=>'John','familyname'=>'','telephone'=>'01423 503000','mobile'=>'7891104265','type'=>'client','disabled'=>0,'client_id'=>'recQOGBS9sd5RtmMP'],
        ['id'=>506,'email'=>'will_scott@trekbikes.com','firstname'=>'Trek','familyname'=>'','telephone'=>'07515 880434','mobile'=>'07515 880434','type'=>'client','disabled'=>0,'client_id'=>'rec2N1S6dHFwWGYtl'],
        ['id'=>507,'email'=>'lwilliams@orbea.com','firstname'=>'Dominic','familyname'=>'Bond','telephone'=>'7984449409','mobile'=>'7984449409','type'=>'client','disabled'=>0,'client_id'=>'recGZRmBm2v0wICMV'],
        ['id'=>508,'email'=>'Bath@trekbikes.com','firstname'=>'Phil','familyname'=>'Newing','telephone'=>'+44 1225 694333','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recMbFzoyEwzw7aIC'],
        ['id'=>509,'email'=>'Bicester@trekbikes.com','firstname'=>'Stuart','familyname'=>'Taylor','telephone'=>'+44 1869 629880','mobile'=>'7807672354','type'=>'client','disabled'=>0,'client_id'=>'recgNJ1LIW2mwVX7M'],
        ['id'=>510,'email'=>'Bracknell@trekbikes.com','firstname'=>'Robin','familyname'=>'Foad','telephone'=>'+44 1344 924444','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recY6zFluWZUPZAGA'],
        ['id'=>511,'email'=>'Bramhall@trekbikes.com','firstname'=>'Jon','familyname'=>'Dillon','telephone'=>'0161 528 3030','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec2pDegHkKILOAPT'],
        ['id'=>512,'email'=>'Bristol@trekbikes.com','firstname'=>'Jon','familyname'=>'Stone','telephone'=>'+44 117 457 8624','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recY2I9EWxzexrwJs'],
        ['id'=>513,'email'=>'edinburgh@trekbikes.com','firstname'=>'Keith','familyname'=>'Stewart','telephone'=>'+44 131 376 4774','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recwWU630KdNAoZYq'],
        ['id'=>514,'email'=>'LondonBattersea@trekbikes.com','firstname'=>'German','familyname'=>'Tortarolo','telephone'=>'+44 20 8146 0565','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recV5O72A3b4Dat1M'],
        ['id'=>515,'email'=>'Manchester@trekbikes.com','firstname'=>'Liam','familyname'=>'Wild','telephone'=>'+44 161 240 3770','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recUqTQdCrDUDVzeh'],
        ['id'=>516,'email'=>'MiltonKeynes@trekbikes.com','firstname'=>'Dawid','familyname'=>'Sowinski','telephone'=>'+44  1908 671122','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec38FA2zBbk0cMEw'],
        ['id'=>517,'email'=>'Poole@trekbikes.com','firstname'=>'Alex','familyname'=>'Poyner','telephone'=>'+44 1202 122088','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recRGDBkMXqraTueg'],
        ['id'=>518,'email'=>'Sheffield@trekbikes.com','firstname'=>'Andy','familyname'=>'Cook','telephone'=>'+44 114 213 8020','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recIFZARd6kdyqB0G'],
        ['id'=>519,'email'=>'Shrewsbury@trekbikes.com','firstname'=>'Peter','familyname'=>'Li','telephone'=>'+44 1743 343775','mobile'=>'7838725934','type'=>'client','disabled'=>0,'client_id'=>'recwfc3HaPyYiV885'],
        ['id'=>520,'email'=>'stalbans@trekbikes.com','firstname'=>'Stuart','familyname'=>'Taylor','telephone'=>'+44 1727 322524','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recxoOWyRYRerrYqw'],
        ['id'=>521,'email'=>'nick@beyond-bikes.co.uk','firstname'=>'nick','familyname'=>'','telephone'=>'1483267676','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recyNVQer1hRxecGL'],
        ['id'=>522,'email'=>'info@geometronbikes.co.uk','firstname'=>'Sam','familyname'=>'','telephone'=>'1600887550','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recHebdvxkTSLptqt'],
        ['id'=>525,'email'=>'pete@alfjonescycles.co.uk','firstname'=>'Pete','familyname'=>'','telephone'=>'01978 854300','mobile'=>'7985339268','type'=>'client','disabled'=>0,'client_id'=>'recbC4ytKH0dUjHP5'],
        ['id'=>527,'email'=>'melissa@jjstrading.co.uk','firstname'=>'Melissa','familyname'=>'','telephone'=>'0113 250 9755','mobile'=>'7881848655','type'=>'client','disabled'=>0,'client_id'=>'recWsxC44cPlXv2Vx'],
        ['id'=>529,'email'=>'sfearn@talk21.com','firstname'=>'Andrew','familyname'=>'Fearn','telephone'=>'1629582089','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recL7ENvQ4T2pzoHO'],
        ['id'=>530,'email'=>'Michael@saddleback.co.uk','firstname'=>'Michael','familyname'=>'','telephone'=>'01454 285285','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recgzz7LZKFHWkFJj'],
        ['id'=>533,'email'=>'norwich@pedalrevolution.co.uk','firstname'=>'Ben','familyname'=>'','telephone'=>'1603614400','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recYus62lJoABdXWa'],
        ['id'=>534,'email'=>'mkay@r-m.de','firstname'=>'Megan','familyname'=>'Kay','telephone'=>'07903 801794','mobile'=>'7903801794','type'=>'client','disabled'=>0,'client_id'=>'recpMhYjnfioDxktO'],
        ['id'=>535,'email'=>'sarahb@cyclesuk.com','firstname'=>'Sarah','familyname'=>'','telephone'=>'01376 345858','mobile'=>'7801862063','type'=>'client','disabled'=>0,'client_id'=>'recaAsTdmKqqF4bXG'],
        ['id'=>536,'email'=>'mule.cycles@gmail.com','firstname'=>'James','familyname'=>'Davis','telephone'=>'01691 590361','mobile'=>'7979144081','type'=>'client','disabled'=>0,'client_id'=>'recQ9VPAEh3VzhjBe'],
        ['id'=>537,'email'=>'PR@fusion-media.co.uk','firstname'=>'Helen','familyname'=>'Dick','telephone'=>'7988115932','mobile'=>'7988115932','type'=>'client','disabled'=>0,'client_id'=>'recJC2qcJqlotml5d'],
        ['id'=>539,'email'=>'london@pinarello.com','firstname'=>'George','familyname'=>'Painter','telephone'=>'2037614388','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'rec6rjx0FLc7aBG7U'],
        ['id'=>546,'email'=>'info@essexbicycles.com','firstname'=>'Stuart','familyname'=>'Vale','telephone'=>'01268 552484','mobile'=>'7801643271','type'=>'client','disabled'=>0,'client_id'=>'recC8jkWWXhc8n2HS'],
        ['id'=>540,'email'=>'marcopolo@applybox.co.uk','firstname'=>'Marco','familyname'=>'Polo','telephone'=>'','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recMvbBMKfJhA7kUd'],
        ['id'=>541,'email'=>'info@tritoncycles.co.uk','firstname'=>'Cara/Luke','familyname'=>'','telephone'=>'2085080682','mobile'=>'7885909914','type'=>'client','disabled'=>0,'client_id'=>'recVYDOGZg2PWQFEx'],
        ['id'=>542,'email'=>'snushah@outlook.com','firstname'=>'Syed','familyname'=>'Shah','telephone'=>'1604626262','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recZ0hFmpWKdoWdFd'],
        ['id'=>543,'email'=>'info@primeclaimssolutions.co.uk','firstname'=>'Dinesh','familyname'=>'Parekh','telephone'=>'7903839085','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recVXcTP6k75cKLWc'],
        ['id'=>547,'email'=>'info@thebicyclelounge.co.uk','firstname'=>'Matt','familyname'=>'Middleton','telephone'=>'1695577240','mobile'=>'7917323965','type'=>'client','disabled'=>0,'client_id'=>'recnp7EIzk6Gc21Ig'],
        ['id'=>549,'email'=>'nickieohara@ribble.com','firstname'=>'Nicola','familyname'=>'Kirk','telephone'=>'01772 963400','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recDTCoGQoPiOySQd'],
        ['id'=>550,'email'=>'mark.epiccycles@gmail.com','firstname'=>'Phil','familyname'=>'Weaver','telephone'=>'01584 705042','mobile'=>'7966311879','type'=>'client','disabled'=>0,'client_id'=>'recBdMz3KgldCNN2j'],
        ['id'=>553,'email'=>'info@velobavarian.co.uk','firstname'=>'Luke','familyname'=>'Frixou','telephone'=>'01332 841950','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recE9Zo1pTSWQhC2B'],
        ['id'=>554,'email'=>'INFO@candncycles.co.uk','firstname'=>'Damian','familyname'=>'Pittock','telephone'=>'01737 760857','mobile'=>'7788107120','type'=>'client','disabled'=>0,'client_id'=>'rec4JknxLp5VT7X49'],
        ['id'=>555,'email'=>'sales@velorunner.co.uk','firstname'=>'peter','familyname'=>'jeffers','telephone'=>'01785 818055','mobile'=>'','type'=>'client','disabled'=>0,'client_id'=>'recaB7Xb8gd1P9SLF'],
        ['id'=>556,'email'=>'invoices.mtbmonster@gmail.com','firstname'=>'Hariette','familyname'=>'Walker Smith','telephone'=>'07962321496','mobile'=>'7716899970','type'=>'client','disabled'=>0,'client_id'=>'recss9cJcGiiPUolZ'],
        ['id'=>557,'email'=>'sales@triharder.co.uk','firstname'=>'Ben','familyname'=>'walker','telephone'=>'1362690069','mobile'=>'7968785928','type'=>'client','disabled'=>0,'client_id'=>'recwnvJ0y5awjgz3n'],
    ];

    public function handle(): void
    {
        $dryRun   = $this->option('dry-run');
        $tenantId = self::TENANT_ID;
        $pwHash   = Hash::make(self::TEMP_PASSWORD);

        // Build airtable_id → client.id map
        $clientMap = Client::where('tenant_id', $tenantId)
            ->pluck('id', 'airtable_id')
            ->toArray();

        $staffImported  = 0;
        $clientImported = 0;
        $skipped        = [];

        foreach ($this->legacyUsers as $u) {
            $name   = trim($u['firstname'] . ' ' . $u['familyname']);
            $email  = strtolower(trim($u['email'] ?? ''));
            $phone  = trim($u['telephone'] ?? '');
            $mobile = trim($u['mobile'] ?? '');

            if ($u['type'] === 'admin' || $u['type'] === 'driver') {
                $role = $u['type'] === 'admin' ? 'tenant_admin' : 'driver';

                if (!$email) {
                    $skipped[] = "#{$u['id']} ({$name}): no email, skipping staff";
                    continue;
                }

                $exists = User::where('tenant_id', $tenantId)->where('email', $email)->exists();
                if ($exists) {
                    $skipped[] = "#{$u['id']} ({$email}): already exists in users";
                    continue;
                }

                if (!$dryRun) {
                    User::create([
                        'tenant_id'  => $tenantId,
                        'name'       => $name,
                        'email'      => $email,
                        'phone'      => $mobile ?: $phone ?: null,
                        'role'       => $role,
                        'password'   => $pwHash,
                        'is_active'  => $u['disabled'] ? false : true,
                    ]);
                }

                $this->line("  [staff]  {$role}: {$email}");
                $staffImported++;

            } elseif ($u['type'] === 'client') {
                $recId    = $u['client_id'];
                $clientId = $recId ? ($clientMap[$recId] ?? null) : null;

                if (!$clientId) {
                    $skipped[] = "#{$u['id']} ({$email}): airtable_id '{$recId}' not found in clients";
                    continue;
                }

                if (!$email) {
                    $skipped[] = "#{$u['id']} ({$name}): no email, skipping client user";
                    continue;
                }

                $exists = ClientUser::where('tenant_id', $tenantId)->where('email', $email)->exists();
                if ($exists) {
                    $skipped[] = "#{$u['id']} ({$email}): already exists in client_users";
                    continue;
                }

                if (!$dryRun) {
                    ClientUser::create([
                        'tenant_id'            => $tenantId,
                        'client_id'            => $clientId,
                        'name'                 => $name,
                        'email'                => $email,
                        'phone'                => $phone ?: null,
                        'mobile'               => $mobile ?: null,
                        'role'                 => 'admin',
                        'password'             => $pwHash,
                        'is_active'            => $u['disabled'] ? false : true,
                        'must_reset_password'  => true,
                    ]);
                }

                $this->line("  [client] {$email} → client #{$clientId}");
                $clientImported++;
            }
        }

        $this->newLine();
        $this->info("Staff imported:  {$staffImported}");
        $this->info("Client users:    {$clientImported}");

        if ($skipped) {
            $this->newLine();
            $this->warn("Skipped (" . count($skipped) . "):");
            foreach ($skipped as $s) $this->line("  · {$s}");
        }

        if ($dryRun) {
            $this->newLine();
            $this->warn('DRY RUN — nothing was saved.');
        }
    }
}
