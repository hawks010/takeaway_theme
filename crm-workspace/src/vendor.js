// React, shared by the Takeaway Manager screens. Built once into manager-vendor.js so each CRM update ships only the app code.
import * as React from 'react';
import * as ReactDOMClient from 'react-dom/client';
import * as JSXRuntime from 'react/jsx-runtime';
window.TakeawayManagerVendor = { React, ReactDOMClient, JSXRuntime };
