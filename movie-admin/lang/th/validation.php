<?php

// ข้อความตรวจสอบข้อมูลภาษาไทย (กฎที่ไม่ได้ระบุไว้จะใช้ภาษาอังกฤษของ Laravel เป็นค่าสำรอง)
return [
    'required' => 'กรุณากรอก :attribute',
    'email' => ':attribute ต้องเป็นอีเมลที่ถูกต้อง',
    'unique' => ':attribute นี้มีอยู่ในระบบแล้ว',
    'exists' => 'ไม่พบ :attribute ที่เลือก',
    'confirmed' => 'การยืนยัน :attribute ไม่ตรงกัน',
    'different' => ':attribute ต้องไม่ซ้ำกับ :other',
    'url' => ':attribute ต้องเป็น URL ที่ถูกต้อง (ขึ้นต้นด้วย https://)',
    'date' => ':attribute ไม่ใช่วันที่ที่ถูกต้อง',
    'before' => ':attribute ต้องเป็นวันที่ก่อน :date',
    'integer' => ':attribute ต้องเป็นจำนวนเต็ม',
    'numeric' => ':attribute ต้องเป็นตัวเลข',
    'regex' => 'รูปแบบ :attribute ไม่ถูกต้อง',
    'in' => ':attribute ที่เลือกไม่ถูกต้อง',
    'prohibited' => 'ไม่อนุญาตให้ส่ง :attribute',
    'image' => ':attribute ต้องเป็นไฟล์รูปภาพ',
    'mimes' => ':attribute ต้องเป็นไฟล์ชนิด :values',
    'between' => [
        'numeric' => ':attribute ต้องอยู่ระหว่าง :min ถึง :max',
        'string' => ':attribute ต้องยาว :min ถึง :max ตัวอักษร',
    ],
    'min' => [
        'numeric' => ':attribute ต้องไม่น้อยกว่า :min',
        'string' => ':attribute ต้องมีอย่างน้อย :min ตัวอักษร',
        'file' => ':attribute ต้องมีขนาดอย่างน้อย :min กิโลไบต์',
    ],
    'max' => [
        'numeric' => ':attribute ต้องไม่เกิน :max',
        'string' => ':attribute ต้องไม่เกิน :max ตัวอักษร',
        'file' => ':attribute ต้องมีขนาดไม่เกิน :max กิโลไบต์',
    ],
    'uploaded' => 'อัปโหลด :attribute ไม่สำเร็จ',

    'attributes' => [
        'title' => 'ชื่อเรื่อง', 'original_title' => 'ชื่อต้นฉบับ', 'synopsis' => 'เรื่องย่อ',
        'release_year' => 'ปีที่ฉาย', 'duration_min' => 'ความยาว', 'age_rating' => 'เรทอายุ',
        'imdb_score' => 'คะแนน', 'director' => 'ผู้กำกับ', 'cast' => 'นักแสดง', 'poster' => 'โปสเตอร์',
        'backdrop' => 'ภาพพื้นหลัง', 'trailer_url' => 'ลิงก์ตัวอย่าง', 'video_url' => 'ลิงก์วิดีโอ',
        'price' => 'ราคา', 'status' => 'สถานะ', 'genres' => 'หมวดหมู่',
        'name' => 'ชื่อ', 'email' => 'อีเมล', 'password' => 'รหัสผ่าน', 'phone' => 'เบอร์โทร',
        'role' => 'บทบาท', 'current_password' => 'รหัสผ่านปัจจุบัน',
        'first_name' => 'ชื่อ', 'last_name' => 'นามสกุล', 'birthday' => 'วันเกิด', 'gender' => 'เพศ',
        'address' => 'ที่อยู่', 'bank_name' => 'ธนาคาร', 'account_name' => 'ชื่อบัญชี',
        'account_no' => 'เลขที่บัญชี', 'member_id' => 'สมาชิก', 'movie_id' => 'หนัง',
        'amount' => 'ยอดเงิน', 'type' => 'ประเภท', 'body' => 'เนื้อหา', 'excerpt' => 'คำโปรย',
        'image' => 'รูปภาพ', 'sort_order' => 'ลำดับ', 'description' => 'คำอธิบาย',
    ],
];
