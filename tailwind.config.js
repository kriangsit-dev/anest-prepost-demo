/** @type {import('tailwindcss').Config} */
module.exports = {
    content: [
      // กำหนด path ของไฟล์ที่จะให้ Tailwind สแกนหา classes ที่คุณใช้งาน
      // ตัวอย่างเช่น:
      "./index.html", // ถ้าคุณมีไฟล์ index.html ใน root
      "./src/**/*.{js,ts,jsx,tsx,vue,html}", // ถ้าคุณมีไฟล์โค้ดในโฟลเดอร์ src
    ],
    theme: {
      extend: {},
    },
    plugins: [],
  }