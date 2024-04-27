<?php

namespace App\Http\Controllers;

use App\LanguagesTranslation;

use Illuminate\Http\Request;
use Validator;

class LanguagesTranslationController extends ApiBaseController
{
    public function getLanguages() {
        $data = [
                    [
                    "id" => 1, 
                    "title" => "English",
                    "code" => "EN",
                    "image" => "storage/images/languages/en.png",
                    "text_direction" => "LTR"
                  ],
                  [
                    "id" => 2,
                    "title" => "Arabic",
                    "code" => "AR",
                    "image" => "storage/images/languages/ar.png",
                    "text_direction" => "RTL"
                ],
            ]; 
    return $this->sendOk($data, 'Languages fetched','301');
    }
    
    public function downloadLanguages(Request $request) {
        
    //     $data1 =  
    //     [
    //         "en" => [
    //           "page1" => [
    //               "id" => 1, 
    //               "title" => "Language Selection Page", 
    //               "translations" => [
    //                  "title" => "Choose Language", 
    //                  "text1" => "You can change this settings from Account - Language" 
    //               ] 
    //           ], 
    //           "page2" => [
    //                     "id" => 2, 
    //                     "title" => "Login Page", 
    //                     "translations" => [
    //                       "label1" => "Mobile", 
    //                       "placeholder1" => "Enter Your Mobile Number", 
    //                       "label2" => "Password", 
    //                       "placeholder2" => "Enter Your Password", 
    //                       "button1" => "Login", 
    //                       "button2" => "Register", 
    //                       "text1" => "Login with Mobile Number?", 
    //                       "text2" => "Forgot Password?", 
    //                       "text3" => "New to our app?", 
    //                       "text4" => "Need Help?", 
    //                       "text5" => "Contact Us" 
    //                     ] 
    //                  ] 
    //         ], 
    //         "ar" => [
    //                           "page1" => [
    //                              "id" => 1, 
    //                              "title" => "Language Selection Page", 
    //                              "translations" => [
    //                                 "title" => "Choose Language", 
    //                                 "text1" => "You can change this settings from Account - Language" 
    //                              ] 
    //                           ], 
    //                           "page2" => [
    //                                   "id" => 2, 
    //                                   "title" => "Login Page", 
    //                                   "translations" => [
    //                                       "label1" => "Mobile", 
    //                                       "placeholder1" => "Enter Your Mobile Number", 
    //                                       "label2" => "Password", 
    //                                       "placeholder2" => "Enter Your Password", 
    //                                       "button1" => "تسجيل الدخول", 
    //                                       "button2" => "Register", 
    //                                       "text1" => "Login with Mobile Number?", 
    //                                       "text2" => "Forgot Password?", 
    //                                       "text3" => "New to our app?", 
    //                                       "text4" => "Need Help?", 
    //                                       "text5" => "Contact Us" 
    //                                   ] 
    //                                 ] 
    //                       ] 
      
    // ]; 
    
//         $data1 = '{
//     "status": "ok",
//     "statuscode": "301",
//     "message": "Language file fetched",
//     "data": {
//         "en": {
//             "page13": {
//                 "title": "Cart",
//                 "translations": {
//                     "alert1": "Are you sure?",
//                     "alert2": "You are about to remove item from cart. This cant be undone.",
//                     "button1": "Proceed",
//                     "button2": "Delete",
//                     "text1": "Inclusive of all taxes",
//                     "text2": "No products found",
//                     "title1": "Cart"
//                 }
//             },
//             "page22": {
//                 "title": "My Address",
//                 "translations": {
//                     "alert1": "Are you sure?",
//                     "alert2": "You are about to delete the address. This cant be undone.",
//                     "button1": "Add Address",
//                     "button2": "EDIT",
//                     "button3": "DELETE",
//                     "title1": "Manage Address"
//                 }
//             },
//             "page19": {
//                 "title": "My Account",
//                 "translations": {
//                     "alert1": "Are you sure?",
//                     "alert2": "You are about to logout.",
//                     "alert3": "Cancel",
//                     "alert4": "OK",
//                     "button1": "Logout",
//                     "button2": "Contact Customer Care",
//                     "button3": "Call",
//                     "label1": "Buddy Details",
//                     "label2": "Mobile",
//                     "placeholder1": "Enter Name",
//                     "placeholder2": "Enter Mobile",
//                     "text1": "Contact Our Customer Care By Call Or Chat",
//                     "title1": "My Account",
//                     "title2": "My Orders",
//                     "title3": "My Address",
//                     "title4": "My Goals",
//                     "title5": "Language",
//                     "title6": "CONTACT CUSTOMER CARE"
//                 }
//             },
//             "page28": {
//                 "title": "Coupon",
//                 "translations": {
//                     "button1": "APPLY",
//                     "placeholder1": "Enter coupon code",
//                     "text1": "Code applied",
//                     "text2": "off with this coupon",
//                     "text3": "Flat",
//                     "text4": "Percentage",
//                     "title1": "Apply Coupon"
//                 }
//             },
//             "page20": {
//                 "title": "Edit Profile",
//                 "translations": {
//                     "button1": "Delete Account?",
//                     "button2": "EDIT",
//                     "button3": "UPDATE",
//                     "button4": "CANCEL",
//                     "label1": "Name",
//                     "label2": "Email",
//                     "label3": "Mobile",
//                     "label4": "DOB",
//                     "label5": "Gender",
//                     "label6": "City",
//                     "label7": "Nationality",
//                     "label8": "Govt ID",
//                     "option1": "Male",
//                     "option2": "Female",
//                     "title1": "Edit Profile"
//                 }
//             },
//             "page2": {
//                 "title": "Login Page",
//                 "translations": {
//                     "button1": "Login Now",
//                     "button2": "Register",
//                     "button3": "Contact Us",
//                     "button4": "Ok",
//                     "label1": "Mobile",
//                     "label2": "Email",
//                     "label3": "Password",
//                     "message1": "Phone number is required",
//                     "message2": "Invalid Phone number",
//                     "message3": "Email is required",
//                     "message4": "Invalid Email",
//                     "message5": "Password is required",
//                     "placeholder1": "Enter mobile",
//                     "placeholder2": "Enter Email",
//                     "placeholder3": "Enter Password",
//                     "placeholder4": "Search Here",
//                     "popup1": "Currently we provide our services in Riyadh only",
//                     "text1": "Login with email?",
//                     "text2": "Forgot password?",
//                     "text3": "New to our app?",
//                     "text4": "Need Help?",
//                     "text5": "Login with Mobile?",
//                     "title1": "Choose Country Code"
//                 }
//             },
//             "page8": {
//                 "title": "Personal Details",
//                 "translations": {
//                     "button1": "Proceed",
//                     "label1": "Choose from the goals listed",
//                     "placeholder1": "Write here..",
//                     "text1": "Cant find your goal? Let us know",
//                     "text2": "You can always change this from",
//                     "text3": "Account Settings page",
//                     "title1": "Goals"
//                 }
//             },
//             "page3": {
//                 "title": "Forgot Password Page",
//                 "translations": {
//                     "button1": "Send OTP",
//                     "button2": "Update",
//                     "label1": "Email",
//                     "label2": "OTP received in SMS",
//                     "label3": "Password",
//                     "label4": "Confirm Password",
//                     "message1": "Email is required",
//                     "message2": "Invalid email",
//                     "message3": "Password is required",
//                     "message4": "Confirm Password is required",
//                     "placeholder1": "Enter Email",
//                     "placeholder2": "Enter Password",
//                     "placeholder3": "Confirm Password",
//                     "text1": "Resend in",
//                     "text2": "seconds",
//                     "title1": "Forgot Password"
//                 }
//             },
//             "page18": {
//                 "title": "Schedule Session",
//                 "translations": {
//                     "button1": "Schedule Session",
//                     "text1": "Conducted By",
//                     "text2": "Date",
//                     "text3": "No dates found",
//                     "text4": "Time",
//                     "text5": "Location",
//                     "text6": "No Address found",
//                     "text7": "Select a date to show time slots available",
//                     "text8": "No time slots found",
//                     "text9": "Fetching time slots...",
//                     "title1": "SCHEDULE SESSIONS"
//                 }
//             },
//             "page4": {
//                 "title": "Get Help Popup Page",
//                 "translations": {
//                     "button1": "Get Help",
//                     "label1": "Mobile",
//                     "placeholder1": "Enter Mobile#",
//                     "text1": "Fill your phone number",
//                     "title1": "Need Help"
//                 }
//             },
//             "page5": {
//                 "title": "Register",
//                 "translations": {
//                     "button1": "Register",
//                     "label1": "Name",
//                     "label2": "Mobile",
//                     "label3": "Email",
//                     "label4": "Password",
//                     "label5": "Confrim Password",
//                     "placeholder1": "enter name",
//                     "placeholder2": "enter mobile",
//                     "placeholder3": "enter email",
//                     "placeholder4": "enter password",
//                     "placeholder5": "confirm password",
//                     "text1": "I agree to terms",
//                     "title1": "Register",
//                     "title2": "Terms & Conditions"
//                 }
//             },
//             "page29": {
//                 "title": "OTP Popup",
//                 "translations": {
//                     "button1": "Verify",
//                     "text1": "OTP is sent to ",
//                     "text2": "Didnt receive OTP?",
//                     "text3": "Request again"
//                 }
//             },
//             "page6": {
//                 "title": "Verify Page",
//                 "translations": {
//                     "button1": "Verify",
//                     "label1": "OTP in mobile",
//                     "label2": "OTP in email",
//                     "text1": "resend in",
//                     "text2": "seconds",
//                     "title1": "Verify"
//                 }
//             },
//             "page23": {
//                 "title": "Choose Location",
//                 "translations": {
//                     "button1": "Confirm Location",
//                     "placeholder1": "Search Places",
//                     "text1": "Use current location",
//                     "text2": "using GPS",
//                     "text3": "Tap on search result to select that location",
//                     "text4": "To set location, Drag and drop location pin or search",
//                     "title1": "Choose Location",
//                     "title2": "Selected Location"
//                 }
//             },
//             "page21": {
//                 "title": "Add Address",
//                 "translations": {
//                     "button1": "Save",
//                     "label1": "Name",
//                     "label2": "Mobile",
//                     "label3": "Address",
//                     "option1": "Home",
//                     "option2": "Work",
//                     "option3": "Others",
//                     "placeholder1": "Enter Name",
//                     "placeholder2": "Enter Mobile",
//                     "title1": "Address"
//                 }
//             },
//             "page7": {
//                 "title": "Personal Details",
//                 "translations": {
//                     "button1": "Continue",
//                     "label1": "Date of Birth",
//                     "label2": "City",
//                     "label3": "Nationality",
//                     "label4": "Govt ID (Optional)",
//                     "label5": "Male",
//                     "label6": "Female",
//                     "placeholder1": "City",
//                     "placeholder2": "Nationality",
//                     "placeholder3": "Enter Govt ID",
//                     "title1": "Personal Details",
//                     "title2": "Choose City",
//                     "title3": "Choose Nationality"
//                 }
//             },
//             "page24": {
//                 "title": "Session Details",
//                 "translations": {
//                     "button1": "contact customer care",
//                     "status1": "Scheduled",
//                     "status2": "Enroute",
//                     "status3": "Completed",
//                     "status4": "Confirmed",
//                     "status5": "Cancelled",
//                     "status6": "Rejected",
//                     "title1": "Session Details"
//                 }
//             },
//             "page11": {
//                 "title": "Package Listing",
//                 "translations": {
//                     "button1": "Apply Filter",
//                     "button2": "Clear Filter",
//                     "label1": "Type",
//                     "label10": "EXPIRY",
//                     "label11": "VALIDITY",
//                     "label12": "Days",
//                     "label13": "Sessions",
//                     "label14": "Buddies",
//                     "label2": "Category",
//                     "label3": "No. of sessions",
//                     "label4": "Price",
//                     "label5": "Buddies",
//                     "label6": "Free",
//                     "label7": "Paid",
//                     "label8": "Single",
//                     "label9": "No. of buddies",
//                     "link1": "Filter",
//                     "title1": "Choose Package",
//                     "title2": "Filter"
//                 }
//             },
//             "page25": {
//                 "title": "Session Details",
//                 "translations": {
//                     "button1": "Call",
//                     "button2": "Cancel",
//                     "label1": "Session Name",
//                     "label2": "Preferred Date",
//                     "label3": "Preferred Time",
//                     "label4": "Address"
//                 }
//             },
//             "page26": {
//                 "title": "My Goals",
//                 "translations": {
//                     "button1": "Save",
//                     "label1": "Choose from the goals listed",
//                     "label2": "Cant find your goal? Let us know",
//                     "placeholder1": "write here..",
//                     "title1": "My Goals"
//                 }
//             },
//             "page12": {
//                 "title": "Package Details",
//                 "translations": {
//                     "button1": "Proceed",
//                     "button2": "Proceed",
//                     "button3": "Skip",
//                     "button4": "Proceed",
//                     "label3": "Do You have any injury?",
//                     "label4": "Need any special Assistance?",
//                     "label5": "Enter Trainer Code below 👇🏼. Please enter 216 if you dont have the trainer code",
//                     "label6": "Yes",
//                     "label7": "No",
//                     "placeholder3": "Enter code",
//                     "placeholder4": "Remarks",
//                     "text1": "Sessions",
//                     "text2": "Days Validity",
//                     "text3": "Buddies",
//                     "text4": "Cost",
//                     "text5": "Please fill out Physical Activity Readiness Questionnaire (PARQ)",
//                     "text6": "Free",
//                     "text7": "out of",
//                     "title1": "Package Details",
//                     "title2": "Buddy Details",
//                     "title3": "PARQ",
//                     "title4": "CHOOSE PREFERRED TRAINER"
//                 }
//             },
//             "page14": {
//                 "title": "Chcekout",
//                 "translations": {
//                     "button1": "Apply Coupon",
//                     "button2": "Proceed to payment",
//                     "button3": "Add/Change Address",
//                     "button4": "Schedule Session",
//                     "button5": "Retry Payment",
//                     "button6": "Remove",
//                     "error1": "Your Payment Failed, Please retry or use another payment method",
//                     "text1": "Inclusive of all taxes",
//                     "text2": "applied",
//                     "title1": "Checkout",
//                     "title2": "Package Details",
//                     "title3": "Order Summary",
//                     "title4": "Address",
//                     "title5": "Package Purchased Successfully",
//                     "title6": "Your Payment Failed"
//                 }
//             },
//             "page16": {
//                 "title": "My Orders",
//                 "translations": {
//                     "button1": "Contact Customer Care",
//                     "title1": "My Bookings",
//                     "title2": "Active",
//                     "title3": "Past"
//                 }
//             },
//             "page27": {
//                 "title": "My Language",
//                 "translations": {
//                     "button1": "Update-تحديث",
//                     "label1": "Chhoose Language",
//                     "title1": "My Language"
//                 }
//             },
//             "page9": {
//                 "title": "Home",
//                 "translations": {
//                     "button1": "Cancel",
//                     "button2": "Reject",
//                     "button3": "Confirm",
//                     "button4": "Rate Now",
//                     "caption1": "HEALTH IS WEALTH",
//                     "caption2": "Crafted with",
//                     "caption3": "in Saudi Arabia",
//                     "label1": "Reason",
//                     "label2": "Add Comment",
//                     "link1": "View All",
//                     "link2": "View All",
//                     "link3": "Explore",
//                     "nav1": "Home",
//                     "nav2": "Packages",
//                     "nav3": "My Bookings",
//                     "nav4": "Account",
//                     "placeholder3": "Add Comment",
//                     "text1": "You have",
//                     "text2": "package",
//                     "text3": "in your cart",
//                     "text4": "Conducted by",
//                     "text5": "On",
//                     "text6": "at",
//                     "text7": "Confirm Session completion on ",
//                     "title1": "Welcome Back",
//                     "title2": "My Sessions",
//                     "title3": "Explore Packages",
//                     "title4": "Cancel Session",
//                     "title5": "Confirm Session completion"
//                 }
//             },
//             "page17": {
//                 "title": "My Order Details",
//                 "translations": {
//                     "button1": "Schedule Now",
//                     "button2": "Contact Customer Care",
//                     "label1": "Sub Total",
//                     "label2": "Tax",
//                     "label3": "Total",
//                     "label4": "Payment Mode",
//                     "text1": "Sessions",
//                     "text2": "Buddies",
//                     "text3": "Expiry",
//                     "text4": "Sessions Scheduled",
//                     "text5": "No Sessions",
//                     "text6": "Please schedule",
//                     "title1": "My Order Details",
//                     "title2": "Sessions",
//                     "title3": "Sessions",
//                     "title4": "Payment Details"
//                 }
//             },
//             "page1": {
//                 "title": "Language Selection Page",
//                 "translations": {
//                     "text1": "You can change this settings from Account - Language",
//                     "title1": "Choose Language"
//                 }
//             },
//             "page10": {
//                 "title": "Categories",
//                 "translations": {
//                     "title1": "Choose Category"
//                 }
//             }
//         },
//         "ar": {
//             "page13": {
//                 "title": "Cart",
//                 "translations": {
//                     "alert1": "هل أنت متأكد؟",
//                     "alert2": "أنت على وشك إزالة العنصر من سلة التسوق. لا يمكن التراجع عن هذا.",
//                     "button1": "اكمل",
//                     "button2": "حذف",
//                     "text1": "شاملة لجميع الضرائب",
//                     "text2": "لم يتم العثور على منتجات",
//                     "title1": "السلة"
//                 }
//             },
//             "page22": {
//                 "title": "My Address",
//                 "translations": {
//                     "alert1": "هل أنت متأكد؟",
//                     "alert2": "أنت على وشك حذف العنوان. لا يمكن التراجع عن هذا.",
//                     "button1": "إضافة عنوان",
//                     "button2": "تعديل",
//                     "button3": "حذف",
//                     "title1": "عنواني"
//                 }
//             },
//             "page19": {
//                 "title": "My Account",
//                 "translations": {
//                     "alert1": "هل أنت متأكد؟",
//                     "alert2": "كنت على وشك تسجيل الخروج.",
//                     "alert3": "الغاء",
//                     "alert4": "تم",
//                     "button1": "تسجيل خروج",
//                     "button2": "اتصل بخدمة العملاء",
//                     "button3": "مكالمة",
//                     "label1": "الاسم",
//                     "label2": "جوال",
//                     "placeholder1": "ادخل الاسم",
//                     "placeholder2": "ادخل رقم الجول",
//                     "text1": "اتصل بخدمة العملاء عن طريق الاتصال أو الدردشة",
//                     "title1": "الحساب",
//                     "title2": "طلباتي",
//                     "title3": "عنواني",
//                     "title4": "اهدافي",
//                     "title5": "اللغة",
//                     "title6": "اتصل بخدمة العملاء"
//                 }
//             },
//             "page28": {
//                 "title": "Coupon",
//                 "translations": {
//                     "button1": "أضف",
//                     "placeholder1": "أدخل الكود",
//                     "text1": "تم تطبيق الرمز",
//                     "text2": "قبالة مع هذه القسيمة",
//                     "text3": "عرض",
//                     "text4": "نسبة مئوية",
//                     "title1": "أضف الكوبون"
//                 }
//             },
//             "page20": {
//                 "title": "Edit Profile",
//                 "translations": {
//                     "button1": "حذف حسابي?",
//                     "button2": "تعديل",
//                     "button3": "تحديث",
//                     "button4": "الغاء",
//                     "label1": "الاسم",
//                     "label2": "الإيميل",
//                     "label3": "جوال",
//                     "label4": "تاريخ الميلاد",
//                     "label5": "جنس",
//                     "label6": "المدينة",
//                     "label7": "الجنسية",
//                     "label8": "رقم الهوية أو الاقامة",
//                     "option1": "ذكر",
//                     "option2": "انثى",
//                     "title1": "تعديل حسابي"
//                 }
//             },
//             "page2": {
//                 "title": "Login Page",
//                 "translations": {
//                     "button1": "تسجيل الدخول",
//                     "button2": "سجل معنا",
//                     "button3": "تواصل معنا",
//                     "button4": "تم",
//                     "label1": "جوال",
//                     "label2": "الإيميل",
//                     "label3": "الرقم السري",
//                     "message1": "نرجو تسجيل رقم الجوال",
//                     "message2": "الرقم غير صحيح",
//                     "message3": "الإيميل الخاص بك",
//                     "message4": "إيميل غير صحيح",
//                     "message5": "رقمك السري",
//                     "placeholder1": "رقم جوالك",
//                     "placeholder2": "أدخل إيميلك",
//                     "placeholder3": "الرقم السري",
//                     "placeholder4": "ابحث هنا",
//                     "popup1": "حالياً فقط في الرياض",
//                     "text1": "سجل معنا بالإيميل",
//                     "text2": "نسيت الرقم السري؟",
//                     "text3": "جديد معنا ؟",
//                     "text4": "أحتاج مساعدة",
//                     "text5": "سجل دخول بالجوال",
//                     "title1": "أختار المدينة"
//                 }
//             },
//             "page8": {
//                 "title": "Personal Details",
//                 "translations": {
//                     "button1": "اكمل",
//                     "label1": "حدد الهدف من القائمة",
//                     "placeholder1": "أكتب هنا",
//                     "text1": "ما حصلت هدفك ؟ قول لنا ايش الهدف",
//                     "text2": "يمكنك دائماً تغيير الهدف من",
//                     "text3": "صفحة حسابي > صفحة اهدافي",
//                     "title1": "حدد الهدف"
//                 }
//             },
//             "page3": {
//                 "title": "Forgot Password Page",
//                 "translations": {
//                     "button1": "ارسال رمز التحقق",
//                     "button2": "تحديث",
//                     "label1": "إيميل",
//                     "label2": "تم ارسال رمز التحقق رسالة",
//                     "label3": "الرقم السري",
//                     "label4": "تأكيد الرقم السري",
//                     "message1": "إيميلك مطلوب",
//                     "message2": "إيميل غير صحيح",
//                     "message3": "رقم سري مطلوب",
//                     "message4": "تأكيد كلمة السر",
//                     "placeholder1": "ادخل ايميلك",
//                     "placeholder2": "باسورد",
//                     "placeholder3": "تاكيد الباسورد",
//                     "text1": "ارسل مره ثانية",
//                     "text2": "لحظات من فضلك",
//                     "title1": "نسيت الرقم السري"
//                 }
//             },
//             "page18": {
//                 "title": "Schedule Session",
//                 "translations": {
//                     "button1": "جدولة الجلسات",
//                     "text1": "منفذة من قبل",
//                     "text2": "حدد التاريخ",
//                     "text3": "لم يتم العثور على تواريخ",
//                     "text4": "حدد الوقت",
//                     "text5": "أختار الموقع",
//                     "text6": "لم يتم العثور على عناوين",
//                     "text7": "حدد تاريخًا لجلب الفترات الزمنية المتاحة",
//                     "text8": "لم يتم العثور على فترات زمنية",
//                     "text9": "جارٍ جلب الفترات الزمنية...",
//                     "title1": "جدولة الجلسة"
//                 }
//             },
//             "page4": {
//                 "title": "Get Help Popup Page",
//                 "translations": {
//                     "button1": "أحتاج مساعدة",
//                     "label1": "الجوال",
//                     "placeholder1": "سجل رقمك",
//                     "text1": "عطينا رقم جوالك",
//                     "title1": "أحتاج مساعدة"
//                 }
//             },
//             "page5": {
//                 "title": "Register",
//                 "translations": {
//                     "button1": "سجل معنا",
//                     "label1": "أسمك",
//                     "label2": "جوالك",
//                     "label3": "إيميلك",
//                     "label4": "رقم السري",
//                     "label5": "تأكيد الرقم السري",
//                     "placeholder1": "سجل الاسم",
//                     "placeholder2": "سجل رقمك",
//                     "placeholder3": "سجل الايميل",
//                     "placeholder4": "سجل رقم السري",
//                     "placeholder5": "تأكيد رقم السري",
//                     "text1": "أوافق على الشروط والاحكام",
//                     "title1": "سجل",
//                     "title2": "الأحكام والشروط"
//                 }
//             },
//             "page29": {
//                 "title": "OTP Popup",
//                 "translations": {
//                     "button1": "تحقق",
//                     "text1": "يتم إرسال OTP إلى",
//                     "text2": "لم تتلق كلمة مرور لمرة واحدة؟",
//                     "text3": "اطلب مرة أخرى"
//                 }
//             },
//             "page6": {
//                 "title": "Verify Page",
//                 "translations": {
//                     "button1": "تأكيد",
//                     "label1": "رمز التحقق وصل لجوالك",
//                     "label2": "رمز التحقق وصل للإيميل",
//                     "text1": "لحظات",
//                     "title1": "تأكيد"
//                 }
//             },
//             "page23": {
//                 "title": "Choose Location",
//                 "translations": {
//                     "button1": "تأكيد عنوانك",
//                     "placeholder1": "بحث عن العنوان",
//                     "text1": "استخدم الموقع الحالي",
//                     "text2": "using GPS",
//                     "text3": "Tap on search result to select that location",
//                     "text4": "لتحديد الموقع، يمكنك السحب عن طريق الخريطة",
//                     "title1": "أختار الموقع",
//                     "title2": "حدد العنوان"
//                 }
//             },
//             "page21": {
//                 "title": "Add Address",
//                 "translations": {
//                     "button1": "احفظ",
//                     "label1": "الاسم",
//                     "label2": "جوال",
//                     "label3": "العنوان",
//                     "option1": "الرئيسية",
//                     "option2": "عمل",
//                     "option3": "آحرون",
//                     "placeholder1": "ادخل الاسم",
//                     "placeholder2": "ادخل رقم الجول",
//                     "title1": "العنوان"
//                 }
//             },
//             "page7": {
//                 "title": "Personal Details",
//                 "translations": {
//                     "button1": "كمل",
//                     "label1": "تاريخ الميلاد",
//                     "label2": "المدينة",
//                     "label3": "الجنسية",
//                     "label4": "رقم الهوية أو الاقامة (اختياري)",
//                     "label5": "ذكر",
//                     "label6": "انثى",
//                     "placeholder2": "حدد الجنسية",
//                     "placeholder3": "سجل رقم الهوية أو الاقامة",
//                     "title1": "البيانات الشخصية",
//                     "title2": "المدينة",
//                     "title3": "الجنسية"
//                 }
//             },
//             "page24": {
//                 "title": "Session Details",
//                 "translations": {
//                     "button1": "اتصل بخدمة العملاء",
//                     "status1": "مجدولة",
//                     "status2": "في المسار",
//                     "status3": "مكتمل",
//                     "status4": "مؤكد",
//                     "status5": "ألغيت",
//                     "status6": "مرفوض",
//                     "title1": "جلساتي"
//                 }
//             },
//             "page11": {
//                 "title": "Package Listing",
//                 "translations": {
//                     "button1": "اضف فلتر",
//                     "button2": "امسح الفلتر",
//                     "label1": "النوع",
//                     "label10": "تاريخ النهاية",
//                     "label11": "الصلاحية",
//                     "label12": "أيام",
//                     "label13": "الجلسات",
//                     "label14": "أشخاص",
//                     "label2": "التصنيف",
//                     "label3": "عدد الجلسات",
//                     "label4": "السعر",
//                     "label5": "آشخاص",
//                     "label6": "مجاناً",
//                     "label7": "مدفوعة",
//                     "label8": "فردي",
//                     "label9": "عدد الأشخاص",
//                     "link1": "فلتر",
//                     "title1": "الباقات",
//                     "title2": "فلتر"
//                 }
//             },
//             "page25": {
//                 "title": "Session Details",
//                 "translations": {
//                     "button1": "مكالمة",
//                     "button2": "الغاء",
//                     "label1": "اسم الجلسة",
//                     "label2": "التاريخ المفضل",
//                     "label3": "الوقت",
//                     "label4": "الموقع"
//                 }
//             },
//             "page26": {
//                 "title": "My Goals",
//                 "translations": {
//                     "button1": "احفظ الهدف",
//                     "label1": "اختار من قائمة الاهداف",
//                     "label2": "ما وجدت الهدف ؟ عطينا هدفك",
//                     "placeholder1": "اكتب هنا",
//                     "title1": "أهدافي"
//                 }
//             },
//             "page12": {
//                 "title": "Package Details",
//                 "translations": {
//                     "button1": "اكمل",
//                     "button2": "اكمل",
//                     "button3": "تخطي",
//                     "button4": "اكمل",
//                     "label3": "هل لديك أي إصابة؟",
//                     "label4": "تحتاج إلى أي مساعدة خاصة",
//                     "label5": "أدخل رمز المدرب هنا 👇🏻 لا تعرف الرمز تقدر تستخدم 216",
//                     "label6": "نعم",
//                     "label7": "لا",
//                     "placeholder3": "أدخل الكود",
//                     "placeholder4": "ملاحظات",
//                     "text1": "الجلسات",
//                     "text2": "صلاحية الايام",
//                     "text3": "الأشخاص",
//                     "text4": "التكلفة",
//                     "text5": "يرجى ملء استبيان جاهزية النشاط البدني (PARQ)",
//                     "text6": "مجاناً",
//                     "text7": "من",
//                     "title1": "الباقات",
//                     "title2": "تفاصيل الأشخاص",
//                     "title3": "PARQ",
//                     "title4": "اختر المدرب المفضل"
//                 }
//             },
//             "page14": {
//                 "title": "Chcekout",
//                 "translations": {
//                     "button1": "أضف الكوبون",
//                     "button2": "المتابعة للدفع",
//                     "button3": "إضافة/ تغييرالعنوان",
//                     "button4": "جدولة الجلسة",
//                     "button5": "أعد محاولة الدفع",
//                     "button6": "يزيل",
//                     "error1": "يرجى إعادة المحاولة باستخدام طريقة دفع أخرى",
//                     "text1": "شاملة لجميع الضرائب",
//                     "text2": "مُطبَّق",
//                     "title1": "الدفع",
//                     "title2": "تفاصيل الباقة",
//                     "title3": "ملخص الطلب",
//                     "title4": "العنوان",
//                     "title5": "تم الشراء بنجاح",
//                     "title6": "فشل دفعتك"
//                 }
//             },
//             "page16": {
//                 "title": "My Orders",
//                 "translations": {
//                     "button1": "اتصل بخدمة العملاء",
//                     "title1": "طلباتي",
//                     "title2": "نشط",
//                     "title3": "السابق"
//                 }
//             },
//             "page27": {
//                 "title": "My Language",
//                 "translations": {
//                     "button1": "Update-تحديث",
//                     "label1": "أختر اللغة",
//                     "title1": "اللغة"
//                 }
//             },
//             "page9": {
//                 "title": "Home",
//                 "translations": {
//                     "button1": "الغاء الحصة",
//                     "button2": "تم الرفض",
//                     "button3": "تأكيد",
//                     "button4": "قيمنا الان",
//                     "caption1": "الصحة هي النعمة",
//                     "caption2": "صنع بـ",
//                     "caption3": "في السعودية",
//                     "label1": "سبب",
//                     "label2": "اضف تعليق",
//                     "link1": "رؤية الكل",
//                     "link2": "رؤية الكل",
//                     "link3": "اكتشف اكثر",
//                     "nav1": "الرئيسية",
//                     "nav2": "الباقات",
//                     "nav3": "حجوزاتي",
//                     "nav4": "حساب",
//                     "placeholder3": "اضف تعليق",
//                     "text1": "لديك",
//                     "text2": "الباقات",
//                     "text3": "في سلة التسوق الخاصة بك",
//                     "text4": "منفذة من قبل",
//                     "text5": "على",
//                     "text6": "في",
//                     "text7": "تأكيد اكتمال الجلسة بالنقر فوق تأكيد",
//                     "title1": "اهلا بعودتك",
//                     "title2": "جلساتي",
//                     "title3": "اكتشف الباقات",
//                     "title4": "سبب الالغاء",
//                     "title5": "تأكيد إكمال الجلسة"
//                 }
//             },
//             "page17": {
//                 "title": "My Order Details",
//                 "translations": {
//                     "button1": "جدولة الجلسة",
//                     "button2": "اتصل بخدمة العملاء",
//                     "label1": "الاجمالي الجزئي",
//                     "label2": "الضريبة",
//                     "label3": "مجموع الدفع",
//                     "label4": "طريقة الدفع",
//                     "text1": "الجلسات",
//                     "text2": "أشخاص",
//                     "text3": "تاريخ النهاية",
//                     "text4": "الجلسات المجدولة",
//                     "text5": "لم يتم تحديد موعد للجلسات بعد",
//                     "text6": "جدولة الجلسة",
//                     "title1": "تفاصيل الباقة",
//                     "title2": "الجلسات",
//                     "title3": "الجلسات",
//                     "title4": "ملخص الدفع"
//                 }
//             },
//             "page1": {
//                 "title": "Language Selection Page",
//                 "translations": {
//                     "text1": "يمكنك تغير اللغة من اعدادات التطبيق",
//                     "title1": "أختر اللغة"
//                 }
//             },
//             "page10": {
//                 "title": "Categories",
//                 "translations": {
//                     "title1": "اختر التصنيف"
//                 }
//             }
//         }
//     }
// }';
    // return $data1;
    
    //   $this->updateTranslations();
    
    
    
        $data = LanguagesTranslation::orderBy('label')->get();
        
        // Initialize an empty array to hold the formatted data
        $translations = [];
        
        // Iterate over each row of data
        foreach ($data as $row) {
            // Extract the relevant values from the row
            $pageId = $row->page_id;
            $label = $row->label;
            $en = $row->translation;
            $ar = $row->translation_ar;
            
            // Add the English translation to the array
            $translations['en'][$pageId]['translations'][$label] = $en;
            
            // Add the Arabic translation to the array
            $translations['ar'][$pageId]['translations'][$label] = $ar;
        }
        
        return $this->sendOk($translations, 'Language file fetched','301');
        
        // $output = array();
        // foreach($data as $item) {
        //     $translations[$item['language']][$item['page_id']]['title'] = $item['page_name'];
        //     $translations[$item['language']][$item['page_id']]['translations'][$item['label']] = $item['translation'];
        // };
        
        // return $this->sendOk($translations, 'Language file fetched','301');
        
        
    
    
    }
    
    public function adminTranslationsList(Request $request) {
        $validator = Validator::make($request->all(), [
            'page_id'  => 'required',
            'language'  => 'required',
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
         
         $data = LanguagesTranslation::
             where('page_id', $request->page_id)
             ->where('language', $request->language)
             ->orderBy('label')
             ->get();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    public function adminTranslationsPages() {
        $data = LanguagesTranslation::
             groupBy('page_id')
             ->get();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    public function adminUpdateTranslationsPage(Request $request) {
        $validator = Validator::make($request->all(), [
            'id'  => 'required',
            'translation' => 'required',
            'translation_ar' => 'required'
         ]);
         
         if($validator->fails())
         {
             return  $this->sendError('Validation Failed',$validator->messages());
         }
        $data = LanguagesTranslation::find($request->id);
        $data->translation = $request->translation;
        $data->translation_ar = $request->translation_ar;
        $data->save();
             
        return $this->sendOk($data, 'Translations fetched','301');
    }
    
    
    public function updateTranslations() {
    // Retrieve all English rows
        $enRows = LanguagesTranslation::where('language', 'en')->get();
    
        // Iterate over each English row
        foreach ($enRows as $enRow) {
            // Find the corresponding Arabic row using a relationship (defined in the model)
            $arRow = LanguagesTranslation::where([
                ['language', 'ar'],
                ['page_id', $enRow->page_id],
                ['label', $enRow->label]
            ])->first();
    
            // If a corresponding Arabic row is found
            if ($arRow) {
                // Update the translation_ar column of the English row
                $enRow->translation_ar = $arRow->translation;
                $enRow->save();
    
                // Delete the Arabic row
                $arRow->delete();
            }
        }
    }
    
    
}
