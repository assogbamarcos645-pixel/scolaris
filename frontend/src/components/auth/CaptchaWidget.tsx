import React, { useEffect, useRef } from 'react';

interface CaptchaWidgetProps {
  driver: 'turnstile' | 'recaptcha' | 'none';
  siteKey: string | null;
  onVerify: (token: string) => void;
  onExpire: () => void;
}

declare global {
  interface Window {
    turnstile?: {
      render: (container: HTMLElement, options: Record<string, any>) => string;
      remove: (widgetId: string) => void;
    };
    grecaptcha?: {
      ready: (cb: () => void) => void;
      render: (container: HTMLElement, options: Record<string, any>) => number;
      reset: (widgetId: number) => void;
    };
  }
}

export const CaptchaWidget: React.FC<CaptchaWidgetProps> = ({
  driver,
  siteKey,
  onVerify,
  onExpire,
}) => {
  const containerRef = useRef<HTMLDivElement | null>(null);
  const widgetIdRef = useRef<string | number | null>(null);

  useEffect(() => {
    if (driver === 'none' || !siteKey || !containerRef.current) {
      return;
    }

    let cancelled = false;
    const scriptId = driver === 'turnstile' ? 'cf-turnstile-script' : 'google-recaptcha-script';
    const scriptSrc =
      driver === 'turnstile'
        ? 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit'
        : 'https://www.google.com/recaptcha/api.js?render=explicit';

    const renderWidget = () => {
      if (cancelled || !containerRef.current) return;

      if (driver === 'turnstile' && window.turnstile) {
        containerRef.current.innerHTML = '';
        widgetIdRef.current = window.turnstile.render(containerRef.current, {
          sitekey: siteKey,
          theme: 'light',
          callback: (token: string) => onVerify(token),
          'expired-callback': () => onExpire(),
          'error-callback': () => onExpire(),
        });
      } else if (driver === 'recaptcha' && window.grecaptcha) {
        window.grecaptcha.ready(() => {
          if (cancelled || !containerRef.current || !window.grecaptcha) return;
          containerRef.current.innerHTML = '';
          widgetIdRef.current = window.grecaptcha.render(containerRef.current, {
            sitekey: siteKey,
            callback: (token: string) => onVerify(token),
            'expired-callback': () => onExpire(),
          });
        });
      }
    };

    const existing = document.getElementById(scriptId) as HTMLScriptElement | null;
    if (existing) {
      renderWidget();
    } else {
      const script = document.createElement('script');
      script.id = scriptId;
      script.src = scriptSrc;
      script.async = true;
      script.defer = true;
      script.onload = renderWidget;
      document.head.appendChild(script);
    }

    return () => {
      cancelled = true;
      if (driver === 'turnstile' && widgetIdRef.current !== null && window.turnstile) {
        try {
          window.turnstile.remove(String(widgetIdRef.current));
        } catch {
          // ignore cleanup errors
        }
      }
    };
  }, [driver, siteKey, onVerify, onExpire]);

  if (driver === 'none' || !siteKey) {
    return null;
  }

  return (
    <div className="flex justify-center py-1">
      <div ref={containerRef} />
    </div>
  );
};
