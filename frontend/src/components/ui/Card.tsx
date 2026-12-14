import React from 'react';
import { cn } from '../../utils/cn';

export interface CardProps extends React.HTMLAttributes<HTMLDivElement> {
  title?: string;
  subtitle?: string;
  action?: React.ReactNode;
}

export const Card: React.FC<CardProps> = ({
  title,
  subtitle,
  action,
  children,
  className,
  ...props
}) => {
  return (
    <div
      className={cn(
        'bg-white border border-[#e2e8e4] rounded-[12px] overflow-hidden',
        className
      )}
      {...props}
    >
      {(title || action) && (
        <div className="px-5 py-4 border-b border-[#eef2ef] flex items-center justify-between gap-4">
          <div>
            {title && <h3 className="text-[15px] font-bold text-[#0f4c3a] tracking-tight">{title}</h3>}
            {subtitle && <p className="text-xs text-[#5c6b64] mt-0.5">{subtitle}</p>}
          </div>
          {action && <div className="flex-shrink-0">{action}</div>}
        </div>
      )}
      <div className="p-5">{children}</div>
    </div>
  );
};
