export const metadata = { title: 'Next.js test app' };

export default function RootLayout({ children }) {
  return (
    <html lang="en">
      <body style={{ fontFamily: 'system-ui, sans-serif', margin: '3rem auto', maxWidth: '42rem', padding: '0 1rem' }}>{children}</body>
    </html>
  );
}
