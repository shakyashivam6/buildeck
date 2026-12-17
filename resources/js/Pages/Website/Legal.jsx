import { Head } from '@inertiajs/react';
import WebsiteLayout from './components/WebsiteLayout';

export default function Legal({ type = 'privacy' }) {
    const privacy = type === 'privacy';
    const sections = privacy
        ? [
              [
                  'collection',
                  'Information we collect',
                  'We may collect name, phone, email, location, material requirements and project details you voluntarily provide.',
              ],
              [
                  'use',
                  'How we use information',
                  'We use information to respond to enquiries, provide quotes, arrange deliveries and improve services.',
              ],
              [
                  'sharing',
                  'Sharing of information',
                  'We do not sell personal information and share limited data only when needed or legally required.',
              ],
              [
                  'security',
                  'Data security',
                  'We use reasonable safeguards, but internet transmission cannot be guaranteed completely secure.',
              ],
              [
                  'rights',
                  'Your choices',
                  'You may request access, correction or deletion subject to applicable requirements.',
              ],
          ]
        : [
              [
                  'acceptance',
                  'Acceptance',
                  'By using this website or placing an enquiry, you agree to these terms.',
              ],
              [
                  'orders',
                  'Enquiries & orders',
                  'An enquiry is not a confirmed purchase until availability and order terms are confirmed directly.',
              ],
              [
                  'pricing',
                  'Pricing & payment',
                  'Prices may change due to market conditions, taxes, freight, quantity or availability.',
              ],
              [
                  'delivery',
                  'Delivery',
                  'Delivery dates are estimates and may vary due to availability, weather, transport or site conditions.',
              ],
              [
                  'liability',
                  'Limitation of liability',
                  'Material selection should be checked against project specifications and professional advice.',
              ],
          ];

    return (
        <WebsiteLayout>
            <Head title={`${privacy ? 'Privacy Policy' : 'Terms & Conditions'} | Buildeck`} />
            <main className="legal_page">
                <section className="breadcrumb">
                    <div className="container">
                        <p>Legal Information</p>
                        <h1>{privacy ? 'Privacy Policy' : 'Terms & Conditions'}</h1>
                        <span>Last updated: 17 December 2026</span>
                    </div>
                </section>
                <section className="legal_content_section">
                    <div className="container legal_layout">
                        <aside className="legal_toc">
                            <h2>On this page</h2>
                            {sections.map(([id, title]) => (
                                <a href={`#${id}`} key={id}>
                                    {title}
                                </a>
                            ))}
                        </aside>
                        <article className="legal_content">
                            {sections.map(([id, title, text]) => (
                                <section key={id}>
                                    <h2 id={id}>{title}</h2>
                                    <p>{text}</p>
                                </section>
                            ))}
                        </article>
                    </div>
                </section>
            </main>
        </WebsiteLayout>
    );
}
