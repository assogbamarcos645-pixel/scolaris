import React, { InputHTMLAttributes, forwardRef } from 'react';
import { cn } from '../../utils/cn';

export interface InputProps extends InputHTMLAttributes<HTMLInputElement> {
  label?: string;
  error?: string;
  helperText?: string;
  leftIcon?: React.ReactNode;
  rightElement?: React.ReactNode;
}

export const Input = forwardRef<HTMLInputElement, InputProps>(
  ({ label, error, helperText, leftIcon, rightElement, className, id, ...props }, ref) => {
    const inputId = id || props.name;

    return (
      <div className="w-full space-y-1.5">
        {label && (
          <label htmlFor={inputId} className="block text-sm font-medium text-[#1c2421]">
            {label}
          </label>
        )}
        <div className="relative">
          {leftIcon && (
            <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#8c9d95]">
              {leftIcon}
            </span>
          )}
          <input
            id={inputId}
            ref={ref}
            className={cn(
              'w-full min-h-[40px] py-2 text-sm text-[#1c2421] bg-white border rounded-[10px] transition-colors duration-150 placeholder:text-[#7c8c85] focus:outline-none focus:ring-2 focus:ring-[#7eb7a3]/40',
              leftIcon ? 'pl-10' : 'px-3.5',
              rightElement ? 'pr-10' : 'pr-3.5',
              error
                ? 'border-[#f87171] focus:border-[#c22a20]'
                : 'border-[#cbd5d0] hover:border-[#94a89f] focus:border-[#0f4c3a]',
              className
            )}
            {...props}
          />
          {rightElement && (
            <span className="absolute inset-y-0 right-0 flex items-center pr-3">
              {rightElement}
            </span>
          )}
        </div>
        {error && <p className="text-xs text-[#c22a20] font-medium">{error}</p>}
        {!error && helperText && <p className="text-xs text-[#5c6b64]">{helperText}</p>}
      </div>
    );
  }
);

Input.displayName = 'Input';
